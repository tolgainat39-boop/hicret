<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use App\Services\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

class Transfer
{
    const COLUMNS = ['sku', 'name', 'brand', 'category_id', 'price', 'stock', 'vat', 'description'];

    private function authorize(Request $r): void
    {
        abort_unless($r->user()->can('inventory'), 403);
    }

    private function rows(string $file, string $ext): \Generator
    {
        if ($ext === 'csv') {
            $f = fopen($file, 'rb');
            try {
                while (($line = fgetcsv($f, 0, ';', '"', '')) !== false) {
                    yield $line;
                }
            } finally {
                fclose($f);
            }
        } elseif ($ext === 'xml') {
            $body = file_get_contents($file);
            if (stripos($body, '<!DOCTYPE') !== false || str_contains($body, "\0")) {
                throw new \RuntimeException;
            }
            $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            if (! $xml || $xml->getName() !== 'products') {
                throw new \RuntimeException;
            }
            yield self::COLUMNS;
            foreach ($xml->product as $product) {
                yield array_map(fn ($key) => (string) $product->$key, self::COLUMNS);
            }
        } elseif ($ext === 'xlsx') {
            $zip = new \ZipArchive;
            if ($zip->open($file) !== true) {
                throw new \RuntimeException;
            }
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'];
                if ($size > 25000000 || $i > 500) {
                    throw new \RuntimeException;
                }
            }
            $zip->close();
            $reader = new Reader;
            $reader->open($file);
            try {
                foreach ($reader->getSheetIterator() as $sheet) {
                    foreach ($sheet->getRowIterator() as $row) {
                        yield $row->toArray();
                    }
                    break;
                }
            } finally {
                $reader->close();
            }
        } else {
            throw new \RuntimeException;
        }
    }

    private function bulk(Request $r)
    {
        $v = $r->validate(['skus' => 'required|string|max:62000', 'operation' => 'required|in:percent,fixed,stock,category,publish,hide,seo', 'category_id' => 'exclude_unless:operation,category|required|integer|exists:categories,id', 'seo_title' => 'exclude_unless:operation,seo|required|string|max:160', 'meta' => 'exclude_unless:operation,seo|required|string|max:250', 'amount' => 'exclude_unless:operation,percent,fixed,stock|required|numeric|decimal:0,2|between:-99999999,99999999']);
        $skus = array_unique(preg_split('/[\s,;]+/', trim($v['skus']), -1, PREG_SPLIT_NO_EMPTY));
        if (! $skus || count($skus) > 1000) {
            return back()->withErrors(['skus' => '1–1000 ürün kodu girin.']);
        }
        $products = DB::table('products')->whereIn('sku', $skus)->get()->keyBy('sku');
        $rows = $before = [];
        $delta = (int) bcmul($v['amount'] ?? '0', '100', 0);
        foreach ($skus as $sku) {
            $p = $products->get($sku);
            if (! $p) {
                return back()->withErrors(['skus' => "SKU bulunamadı · $sku"]);
            }
            $price = match ($v['operation']) {
                'percent' => (int) bcadd(bcdiv(bcmul((string) $p->price, (string) (10000 + $delta), 0), '10000', 4), '0.5', 0),
                'fixed' => $p->price + $delta,
                default => $p->price
            };
            $stock = $v['operation'] === 'stock' ? $p->stock + intdiv($delta, 100) : $p->stock;
            if ($price < 1 || $price > 9999999900 || ($p->sale && $price <= $p->sale && $v['operation'] !== 'stock') || $stock < 0 || $stock > 1000000 || ($v['operation'] === 'stock' && $delta % 100)) {
                return back()->withErrors(['amount' => "Fiyat, kampanya veya stok sınırı geçersiz · $sku"]);
            }
            $extra = match ($v['operation']) {
                'category' => ['category_id' => (int) $v['category_id']],
                'publish','hide' => ['active' => $v['operation'] === 'publish' ? 1 : 0],
                'seo' => array_map(fn ($text) => strtr($text, ['{urun}' => $p->name, '{sku}' => $p->sku, '{marka}' => $p->brand]), Arr::only($v, ['seo_title', 'meta'])),
                default => []
            };
            if ((! empty($extra['active']) && ! $p->photo) || mb_strlen($extra['seo_title'] ?? '') > 160 || mb_strlen($extra['meta'] ?? '') > 250) {
                return back()->withErrors(['skus' => "Kapak görseli eksik veya SEO metni çok uzun · $sku"]);
            }
            $before[$sku] = $p;
            $rows[] = $extra + ['sku' => $sku, 'name' => $p->name, 'price' => $price, 'stock' => $stock, 'version' => hash('sha256', json_encode(Arr::except((array) $p, ['views'])))];
        }
        $updates = count($rows);
        $key = Str::random(48);
        Cache::put('import:'.$r->user()->id.':'.$key, $rows, now()->addMinutes(10));

        return view('transfer', compact('rows', 'updates', 'key', 'before') + ['invalid' => []]);
    }

    public function preview(Request $r)
    {
        $this->authorize($r);
        if ($r->isMethod('get')) {
            return view('transfer');
        }
        if ($r->has('operation')) {
            return $this->bulk($r);
        }
        $r->validate(['file' => 'required|file|max:3072|extensions:csv,xlsx,xml']);
        $file = $r->file('file');
        $rows = [];
        $errors = [];
        $seen = [];
        $i = 0;
        try {
            foreach ($this->rows($file->getRealPath(), strtolower($file->getClientOriginalExtension())) as $line) {
                if (++$i > 1001) {
                    throw new \RuntimeException;
                }
                if ($i === 1) {
                    $line[0] = ltrim($line[0], "\xef\xbb\xbf");
                    if ($line !== self::COLUMNS) {
                        throw new \RuntimeException;
                    }

                    continue;
                }
                if (count($line) !== 8) {
                    $errors[] = "$i · Alan sayısı hatalı.";

                    continue;
                }
                $data = array_combine(self::COLUMNS, array_map(fn ($v) => trim((string) $v), $line));
                $check = Validator::make($data, ['sku' => 'required|alpha_dash:ascii|max:60', 'name' => 'required|string|max:140', 'brand' => 'required|string|max:120', 'category_id' => 'required|integer', 'price' => 'required|numeric|decimal:0,2|min:0.01|max:99999999', 'stock' => 'required|integer|min:0|max:1000000', 'vat' => 'required|integer|min:0|max:100', 'description' => 'required|string|max:20000']);
                $sku = strtoupper($data['sku']);
                if ($check->fails() || isset($seen[$sku])) {
                    $errors[] = "$i · ".($check->fails() ? implode(', ', $check->errors()->keys()) : 'Tekrarlanan SKU');

                    continue;
                }
                $seen[$sku] = true;
                $data['price'] = (int) bcmul($data['price'], '100', 0);
                $rows[$i] = $data;
            }
        } catch (\Throwable) {
            return back()->withErrors(['file' => 'Dosya okunamadı. Şablonu, UTF-8 kodlamasını ve 1000 satır sınırını kontrol edin.']);
        }
        $categories = DB::table('categories')->pluck('id')->all();
        $brands = DB::table('brands')->pluck('name')->all();
        $existing = DB::table('products')->whereIn('sku', array_column($rows, 'sku'))->get()->keyBy(fn ($p) => strtoupper($p->sku));
        $updates = 0;
        foreach ($rows as $i => $data) {
            $old = $existing->get(strtoupper($data['sku']));
            if (! in_array($data['brand'], $brands, true) || ! in_array((int) $data['category_id'], $categories, true) || ($old && $old->sku !== $data['sku'])) {
                unset($rows[$i]);
                $errors[] = "$i · Marka, kategori veya SKU yazımı hatalı.";

                continue;
            }
            $rows[$i]['version'] = $old ? hash('sha256', json_encode(Arr::except((array) $old, ['views']))) : null;
            if ($old) {
                $updates++;
            }
        }
        $key = Str::random(48);
        Cache::put('import:'.$r->user()->id.':'.$key, $rows, now()->addMinutes(10));

        return view('transfer', compact('rows', 'updates', 'key') + ['invalid' => $errors]);
    }

    public function commit(Request $r)
    {
        $this->authorize($r);
        $r->validate(['key' => 'required|alpha_num:ascii|size:48', 'password' => 'required|current_password']);
        $key = 'import:'.$r->user()->id.':'.$r->key;
        $rows = Cache::get($key);
        if (! $rows) {
            throw ValidationException::withMessages(['file' => 'Önizleme süresi doldu.']);
        }
        DB::transaction(function () use ($rows, $r) {
            $existing = DB::table('products')->whereIn('sku', array_column($rows, 'sku'))->orderBy('id')->lockForUpdate()->get()->keyBy('sku');
            foreach ($rows as $data) {
                $old = $existing->get($data['sku']);
                if (($old ? hash('sha256', json_encode(Arr::except((array) $old, ['views']))) : null) !== $data['version']) {
                    throw ValidationException::withMessages(['file' => 'Kayıtlar değişti. Yeni önizleme oluşturun.']);
                }
                unset($data['version']);
                $bulk = ! isset($data['brand']);
                if ($bulk) {
                    $data = Arr::only($data, ['price', 'stock', 'category_id', 'active', 'seo_title', 'meta']);
                    if (isset($data['category_id']) && ! DB::table('categories')->where('id', $data['category_id'])->lockForUpdate()->exists()) {
                        throw ValidationException::withMessages(['category_id' => 'Kategori artık mevcut değil.']);
                    }
                } else {
                    $data['search'] = Catalog::normalize(implode(' ', [$data['name'], $data['sku'], $data['brand'], $old->model ?? '', $old->barcode ?? '', $old->variant ?? '']));
                }
                if ($old) {
                    $id = $old->id;
                    DB::table('products')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('products')->insertGetId($data + ['slug' => Str::slug($data['name']).'-'.bin2hex(random_bytes(4)), 'photo' => '', 'active' => false]);
                }
                Catalog::stock($id, $data['stock'] - ($old->stock ?? 0), $bulk ? 'Toplu düzenleme' : 'İçe aktarım');
                if (! $old || $data['price'] !== $old->price) {
                    DB::table('prices')->insert(['product_id' => $id, 'price' => $data['price'], 'sale' => $old->sale ?? null, 'created_at' => now()]);
                }
                Finance::audit($r->user()->id, $bulk ? "Toplu düzenleme #$id ".implode(',', array_keys(array_diff_assoc($data, (array) $old)))." · $old->price → {$data['price']} kuruş · $old->stock → {$data['stock']} adet" : "İçe aktarılan ürün #$id");
            }
        });
        Cache::forget($key);

        return redirect('/panel/katalog')->with('ok', count($rows).' kayıt işlendi. Yeni ürünler kapak fotoğrafı eklenene kadar taslaktır.');
    }

    public function export(Request $r, string $ext)
    {
        $this->authorize($r);
        abort_unless(in_array($ext, ['csv', 'xml', 'xlsx']), 404);

        return response()->streamDownload(function () use ($ext) {
            $out = fopen('php://output', 'wb');
            if ($ext === 'xlsx') {
                $writer = new Writer;
                $writer->openToStream($out);
                $writer->addRow(Row::fromValues(self::COLUMNS));
            } elseif ($ext === 'csv') {
                fputcsv($out, self::COLUMNS, ';', '"', '');
            } else {
                echo '<?xml version="1.0" encoding="UTF-8"?><products>';
            }
            foreach (DB::table('products')->lazyById(250) as $p) {
                $p->price = number_format($p->price / 100, 2, '.', '');
                $line = array_map(fn ($key) => $p->$key, self::COLUMNS);
                if ($ext === 'csv') {
                    fputcsv($out, array_map(fn ($v) => preg_match('/^[=+@\-\t\r]/', (string) $v) ? "'".$v : $v, $line), ';', '"', '');
                } elseif ($ext === 'xlsx') {
                    $writer->addRow(Row::fromValues($line, detectFormulas: false));
                } else {
                    echo '<product>';
                    foreach (self::COLUMNS as $key) {
                        echo "<$key>".htmlspecialchars($p->$key, ENT_XML1 | ENT_QUOTES, 'UTF-8')."</$key>";
                    }
                    echo '</product>';
                }
            }
            if ($ext === 'xlsx') {
                $writer->close();
            }
            if ($ext === 'xml') {
                echo '</products>';
            }
        }, "urunler.$ext");
    }
}

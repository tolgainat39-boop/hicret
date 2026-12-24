<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use App\Services\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Inventory
{
    private function authorize(Request $r): void
    {
        abort_unless($r->user()->can('inventory'), 403);
    }

    public function index(Request $r, ?int $id = null)
    {
        $this->authorize($r);
        $product = $id ? DB::table('products')->where('id', $id)->firstOrFail() : null;
        $specs = $id ? DB::table('specs')->where('product_id', $id)->get()->map(fn ($s) => "$s->name=$s->value")->implode("\n") : '';
        $q = DB::table('products');
        if ($r->filled('q')) {
            Catalog::search($q, $r->string('q'));
        }
        if ($r->boolean('low')) {
            $q->whereColumn('stock', '<=', 'threshold');
        }

        return view('inventory', compact('product', 'specs') + ['products' => $q->latest('id')->paginate(25)->withQueryString(), 'categories' => DB::table('categories')->orderBy('name')->get(), 'brands' => DB::table('brands')->orderBy('name')->get(), 'moves' => DB::table('stock_movements')->when($id, fn ($q) => $q->where('product_id', $id))->latest('id')->limit(30)->get()]);
    }

    public function taxonomy(Request $r, string $type)
    {
        $this->authorize($r);
        abort_unless(in_array($type, ['brands', 'categories']), 404);
        $data = $r->validate(['name' => 'required|string|max:120|unique:'.$type, 'description' => 'nullable|string|max:5000']);
        if ($type === 'categories') {
            $data += $r->validate(['parent_id' => 'nullable|integer|exists:categories,id']);
        }
        $r->validate(['image' => 'nullable|image|mimes:jpg,png,webp|max:4096']);
        if ($r->hasFile('image')) {
            $path = $r->file('image')->store($type, 'public');
            abort_unless($path, 500);
            $data[$type === 'brands' ? 'logo' : 'photo'] = $path;
        }
        $slug = Str::slug($data['name']);
        if (! $slug || DB::table($type)->where('slug', $slug)->exists()) {
            $slug .= '-'.bin2hex(random_bytes(4));
        }
        $id = DB::table($type)->insertGetId($data + compact('slug'));
        Finance::audit($r->user()->id, "Eklendi $type #$id");

        return back()->with('ok', 'Kaydedildi.');
    }

    public function save(Request $r, ?int $id = null)
    {
        $this->authorize($r);
        $data = $r->validate([
            'name' => 'required|string|max:140', 'brand' => 'required|string|max:120|exists:brands,name', 'sku' => ['required', 'alpha_dash:ascii', 'max:60', Rule::unique('products')->ignore($id)],
            'description' => 'required|string|max:20000', 'category_id' => 'required|integer|exists:categories,id',
            'price' => 'required|numeric|decimal:0,2|min:0.01|max:99999999', 'stock' => 'required|integer|min:0|max:1000000', 'vat' => 'required|integer|min:0|max:100',
            'minimum' => 'required|integer|min:1|max:10000', 'maximum' => 'required|integer|gte:minimum|max:10000', 'threshold' => 'required|integer|min:0|max:1000000',
            'sale' => 'nullable|numeric|decimal:0,2|min:0.01|lt:price', 'starts' => 'nullable|required_with:sale|date_format:Y-m-d', 'ends' => 'nullable|required_with:sale|date_format:Y-m-d|after_or_equal:starts',
            'model' => 'nullable|string|max:120', 'barcode' => 'nullable|string|max:120', 'variant' => 'nullable|required_with:family|string|max:120', 'family' => 'nullable|required_with:variant|string|max:120',
            'seo_title' => 'nullable|string|max:160', 'meta' => 'nullable|string|max:250', 'alt' => 'nullable|string|max:200', 'warranty' => 'nullable|string|max:3000', 'service' => 'nullable|string|max:3000', 'lead_time' => 'nullable|string|max:500']);
        $r->validate(['photo' => ($id && DB::table('products')->where('id', $id)->value('photo') ? 'nullable' : 'required').'|image|mimes:jpg,png,webp|max:4096', 'gallery' => 'nullable|array|max:20', 'gallery.*' => 'image|mimes:jpg,png,webp|max:4096', 'manual' => 'nullable|file|mimes:pdf|max:10240', 'specs' => 'nullable|string|max:8000', 'previous' => ($id ? 'required' : 'nullable').'|integer']);
        $data += $r->validate(['kg' => 'nullable|numeric|decimal:0,3|min:0.001|max:999999', 'dimensions' => 'nullable|string|max:120', 'origin' => 'nullable|string|max:120', 'video' => 'nullable|url:https|max:250', 'surcharge' => 'nullable|numeric|decimal:0,2|min:0|max:999999']);
        $data['surcharge'] = bcmul($data['surcharge'] ?? 0, '100', 0);
        if ($r->user()->role === 'Süper Yönetici') {
            $r->validate(['cost' => 'nullable|numeric|decimal:0,2|min:0|max:99999999']);
            if ($r->has('cost')) {
                $data['cost'] = $r->filled('cost') ? bcmul($r->cost, '100', 0) : null;
            }
        }
        $r->validate(['catalog_pdf' => 'nullable|file|mimes:pdf|max:10240']);
        $specs = [];
        foreach (preg_split('/\R/', $r->input('specs') ?? '') as $line) {
            if (! trim($line)) {
                continue;
            }
            [$key,$value] = array_map('trim', array_pad(explode('=', $line, 2), 2, ''));
            $normalized = Catalog::normalize($key);
            if (! $key || ! $value || isset($specs[$normalized]) || mb_strlen($key) > 80 || mb_strlen($value) > 150) {
                throw ValidationException::withMessages(['specs' => 'Her satırda benzersiz Özellik=Değer girin.']);
            }
            $specs[$normalized] = ['name' => $key, 'value' => $value];
        }
        foreach (['active', 'featured', 'purchasable', 'quotable'] as $flag) {
            $data[$flag] = $r->boolean($flag);
        }
        $data['freight_quote'] = $r->boolean('freight_quote');
        if ($data['freight_quote']) {
            $data['purchasable'] = false;
            $data['quotable'] = true;
        }
        $data['price'] = (int) bcmul($data['price'], '100', 0);
        $data['sale'] = empty($data['sale']) ? null : (int) bcmul($data['sale'], '100', 0);
        $data['search'] = Catalog::normalize(implode(' ', array_intersect_key($data, array_flip(['name', 'brand', 'model', 'sku', 'barcode', 'variant']))).' '.$r->input('specs'));
        $files = [];
        try {
            foreach (['photo', 'manual', 'catalog_pdf'] as $field) {
                if ($r->hasFile($field)) {
                    $data[$field] = $r->file($field)->store('products', 'public');
                    abort_unless($data[$field], 500);
                    $files[] = $data[$field];
                }
            }
            $gallery = [];
            foreach ($r->file('gallery', []) as $file) {
                $path = $file->store('products', 'public');
                abort_unless($path, 500);
                $files[] = $gallery[] = $path;
            }
            DB::transaction(function () use ($r, $id, $data, $gallery, $specs) {
                $old = $id ? DB::table('products')->where('id', $id)->lockForUpdate()->firstOrFail() : null;
                if ($old) {
                    if ($old->stock !== $r->integer('previous')) {
                        throw ValidationException::withMessages(['stock' => 'Stok değişti. Sayfayı yenileyin.']);
                    }
                    DB::table('products')->where('id', $id)->update($data);
                    DB::table('specs')->where('product_id', $id)->delete();
                } else {
                    $id = DB::table('products')->insertGetId($data + ['slug' => Str::slug($data['name']).'-'.bin2hex(random_bytes(3))]);
                }
                foreach ($gallery as $path) {
                    DB::table('photos')->insert(['product_id' => $id, 'path' => $path]);
                }
                foreach ($specs as $spec) {
                    DB::table('specs')->insert($spec + ['product_id' => $id]);
                }
                if (! $old || $old->price !== $data['price'] || $old->sale !== $data['sale']) {
                    DB::table('prices')->insert(['product_id' => $id, 'price' => $data['price'], 'sale' => $data['sale'], 'created_at' => now()]);
                }
                Catalog::stock($id, $data['stock'] - ($old->stock ?? 0), 'Panel');
                Finance::audit($r->user()->id, ($old ? 'Ürün değişti' : 'Ürün eklendi')." #$id");
            });
        } catch (\Throwable $e) {
            \Storage::disk('public')->delete($files);
            throw $e;
        }

        return redirect('/panel/katalog')->with('ok', 'Ürün kaydedildi.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use XMLWriter;

class Discovery
{
    public function category(Request $r, string $slug, Shop $shop)
    {
        DB::table('categories')->where('slug', $slug)->firstOrFail();
        $r->merge(['category' => $slug]);

        return $shop->catalog($r);
    }

    public function brand(Request $r, string $slug, Shop $shop)
    {
        $brand = DB::table('brands')->where('slug', $slug)->firstOrFail();
        $r->merge(['brand' => $brand->name]);

        return $shop->catalog($r);
    }

    public function feed(Request $r)
    {
        $merchant = $r->is('merchant.xml');

        return response()->stream(function () use ($merchant) {
            $xml = new XMLWriter;
            $xml->openURI('php://output');
            $xml->startDocument('1.0', 'UTF-8');
            $link = function (string $path) use ($xml) {
                $xml->startElement('url');
                $xml->writeElement('loc', url($path));
                $xml->endElement();
            };
            if ($merchant) {
                $xml->startElement('rss');
                $xml->writeAttribute('version', '2.0');
                $xml->writeAttribute('xmlns:g', 'http://base.google.com/ns/1.0');
                $xml->startElement('channel');
                $xml->writeElement('title', DB::table('settings')->value('title'));
                $xml->writeElement('link', url('/'));
                $xml->writeElement('description', 'Ürün kataloğu');
            } else {
                $xml->startElement('urlset');
                $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
                $link('/');
                $link('/katalog');
                $link('/iletisim');
                $link('/rehber');
                foreach (DB::table('pages')->where('published', true)->where('noindex', false)->lazyById() as $p) {
                    $link('/bilgi/'.$p->slug);
                }
                foreach (DB::table('categories')->lazyById() as $c) {
                    $link('/kategori/'.$c->slug);
                }
                foreach (DB::table('brands')->lazyById() as $b) {
                    $link('/marka/'.$b->slug);
                }
            }
            foreach (DB::table('products')->where('active', true)->lazyById(250) as $p) {
                if (! $merchant) {
                    $link('/urun/'.$p->slug);

                    continue;
                }
                if (! $p->purchasable) {
                    continue;
                }
                $xml->startElement('item');
                $fields = ['id' => $p->sku, 'title' => $p->name, 'description' => mb_substr($p->description, 0, 5000), 'link' => url('/urun/'.$p->slug), 'brand' => $p->brand, 'image_link' => asset('storage/'.$p->photo), 'price' => number_format(Catalog::price($p) / 100, 2, '.', '').' TRY', 'availability' => $p->stock >= $p->minimum ? 'in_stock' : 'out_of_stock'];
                if ($p->barcode) {
                    $fields['gtin'] = $p->barcode;
                }
                foreach ($fields as $key => $value) {
                    $xml->writeElement('g:'.$key, $value);
                }
                $xml->endElement();
            }
            $xml->endDocument();
            $xml->flush();
        }, 200, ['Content-Type' => 'application/xml; charset=utf-8', 'Cache-Control' => 'public, max-age=900']);
    }
}

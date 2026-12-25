<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use App\Services\Finance;
use App\Services\Navigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Showcase
{
    public function home()
    {
        $today = today()->toDateString();
        $sections = DB::table('sections')->where('active', true)->orderBy('position')->orderBy('id')->get();
        $banners = DB::table('banners')->where('active', true)->where(fn ($q) => $q->whereNull('starts')->orWhere('starts', '<=', $today))->where(fn ($q) => $q->whereNull('ends')->orWhere('ends', '>=', $today))->orderBy('position')->orderBy('id')->get();
        $cats = DB::table('categories')->orderBy('position')->orderBy('id')->get();
        $brands = DB::table('brands')->orderBy('name')->get();
        $pages = DB::table('pages')->where('published', true)->get()->keyBy('slug');
        $blocks = [];
        foreach ($sections as $section) {
            $q = DB::table('products')->where('active', true);
            switch ($section->kind) {
                case 'jeneratorler':case 'hava-kompresorleri':
                    $ids = [$cats->firstWhere('slug', $section->kind)->id ?? 0];
                    do {
                        $before = count($ids);
                        $ids = array_unique([...$ids, ...$cats->whereIn('parent_id', $ids)->pluck('id')->all()]);
                    } while (count($ids) > $before);
                    $q->whereIn('category_id', $ids)->where('featured', true);
                    break;
                case 'sale':$q->whereRaw(Catalog::priceSql().' < price');
                    break;
                case 'new':$q->latest('id');
                    break;
                case 'best':
                    $sales = DB::table('stock_movements')->join('orders', 'orders.id', '=', 'stock_movements.order_id')->where('status', 'Ödeme Onaylandı')->where('delivery', '!=', 'İade Edildi')->where('quantity', '<', 0)->selectRaw('product_id, SUM(-quantity) AS sold')->groupBy('product_id');
                    $q->joinSub($sales, 'totals', 'products.id', '=', 'totals.product_id')->orderByDesc('sold');
                    break;
                default:continue 2;
            }
            $blocks[$section->kind] = $q->limit(4)->get();
        }

        return view('showcase', compact('sections', 'blocks', 'banners', 'cats', 'brands', 'pages'));
    }

    public function edit(Request $r)
    {
        abort_unless($r->user()->role === 'Süper Yönetici', 403);

        return view('theme', ['sections' => DB::table('sections')->orderBy('position')->get(), 'banners' => DB::table('banners')->orderBy('position')->get(), 'settings' => DB::table('settings')->find(1)]);
    }

    public function save(Request $r, string $type)
    {
        abort_unless($r->user()->role === 'Süper Yönetici', 403);
        $files = [];
        switch ($type) {
            case 'settings':
                $data = $r->validate(['slogan' => 'nullable|string|max:140', 'hours' => 'nullable|string|max:140']);
                $data += $r->validate(['footer_text' => 'nullable|string|max:240', 'support_message' => 'nullable|string|max:240', 'maps' => 'nullable|url:https|max:250', 'instagram' => 'nullable|url:https|max:250', 'linkedin' => 'nullable|url:https|max:250']);
                $data['support_mobile'] = $r->boolean('support_mobile');
                $data['support_desktop'] = $r->boolean('support_desktop');
                $data += $r->validate(['measurement' => ['nullable', 'string', 'regex:/^(G|GTM)-[A-Z0-9]{4,20}$/D'], 'navigation' => 'nullable|string|max:2000']);
                Navigation::parse($data['navigation'] ?? null);
                $data['mobile_nav'] = $r->boolean('mobile_nav');
                $files = ['logo', 'mobile_logo', 'white_logo', 'favicon'];
                $id = 1;
                break;
            case 'sections':
                $r->validate(['id' => 'required|integer|exists:sections,id']);
                $id = $r->integer('id');
                $data = $r->validate(['title' => 'required|string|max:140', 'content' => 'nullable|string|max:3000', 'position' => 'required|integer|min:0|max:999']);
                $data['active'] = $r->boolean('active');
                break;
            case 'banners':
                $r->validate(['id' => 'nullable|integer|exists:banners,id']);
                $id = $r->integer('id');
                $data = $r->validate(['heading' => 'required|string|max:140', 'description' => 'required|string|max:500', 'button' => 'required|string|max:60', 'path' => ['required', 'regex:~^/(?:[a-z0-9?&=_/-]+)?$~iD', 'not_regex:~^//~', 'max:220'], 'position' => 'required|integer|min:0|max:999', 'starts' => 'nullable|date_format:Y-m-d', 'ends' => 'nullable|date_format:Y-m-d|after_or_equal:starts']);
                $data['active'] = $r->boolean('active');
                $files = ['desktop', 'mobile'];
                break;
            default:abort(404);
        }
        $r->validate(array_fill_keys($files, 'nullable|image|mimes:jpg,png,webp|max:4096'));
        foreach ($files as $key) {
            if ($r->hasFile($key)) {
                $data[$key] = $r->file($key)->store('theme', 'public');
                abort_unless($data[$key], 500);
            }
        }
        if ($id) {
            DB::table($type)->where('id', $id)->update($data);
        } else {
            $id = DB::table($type)->insertGetId($data);
        }
        Finance::audit($r->user()->id, "Görünüm $type #$id");

        return back()->with('ok', 'Görünüm güncellendi.');
    }
}

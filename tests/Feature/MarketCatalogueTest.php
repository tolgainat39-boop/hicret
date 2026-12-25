<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_quoted_catalogue_and_reimport(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $this->artisan('hicret:katalog-20261225')->assertSuccessful();
        $this->assertDatabaseCount('products', 12);
        $expected = [3405350, 2266420, 2619728, 3720756, 1433250, 779314, 621648, 690087, 534138, 519935, 526442, 519935];
        foreach (DB::table('products')->orderBy('id')->get() as $i => $p) {
            $this->assertSame($expected[$i], $p->price);
            $this->assertNull($p->sale);
            $this->assertSame(0, $p->stock);
            $this->assertFalse((bool) $p->purchasable);
            Storage::disk('public')->assertExists($p->photo);
            $this->get('/urun/'.$p->slug)->assertOk()->assertSee('id="teklif"', false)->assertDontSee('Sepete ekle');
        }
        foreach (['/', '/katalog', '/kategori/jeneratorler', '/urun/'.DB::table('products')->value('slug')] as $url) {
            $this->get($url)->assertOk()->assertSee('%20 KDV dahil · Stok ve teslim süresi için teklif isteyin')
                ->assertDontSee('@else')->assertDontSee('Stok 0');
        }
        $this->get('/kategori/jeneratorler')->assertSee('AAP 8000E');
        $this->get('/kategori/hava-kompresorleri')->assertSee('SC 1050');
        DB::table('products')->where('id', 1)->update(['price' => 9000000, 'stock' => 3]);
        $this->artisan('hicret:katalog-20261225')->assertSuccessful();
        $this->assertDatabaseCount('products', 12);
        $this->assertDatabaseCount('prices', 12);
        $this->assertDatabaseHas('products', ['id' => 1, 'price' => 9000000, 'stock' => 3]);
        DB::table('products')->where('id', 1)->update(['purchasable' => true]);
        $this->get('/urun/'.DB::table('products')->find(1)->slug)->assertSee('%20 KDV dahil · Stok 3')
            ->assertSee('Sepete ekle')->assertDontSee('Stok ve teslim süresi için teklif isteyin');
    }
}

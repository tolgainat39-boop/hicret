<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_lifecycle()
    {
        $this->withoutVite();
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'Ürün Yetkilisi']));
        $this->get('/panel/katalog')->assertOk();
        $this->post('/panel/tanim/brands', ['name' => 'Test'])->assertSessionDoesntHaveErrors();
        $this->post('/panel/tanim/categories', ['name' => 'Test', 'parent_id' => 1])->assertSessionDoesntHaveErrors();
        $data = ['name' => 'Güçlü Jeneratör', 'sku' => 'GX-1', 'brand' => 'Test', 'category_id' => DB::table('categories')->max('id'), 'family' => 'GX', 'variant' => '10 kVA', 'description' => 'Test', 'price' => 500, 'vat' => 20, 'stock' => 5, 'active' => 1, 'purchasable' => 1, 'minimum' => 1, 'maximum' => 5, 'threshold' => 2, 'sale' => 450, 'starts' => today()->toDateString(), 'ends' => today()->addDay()->toDateString(), 'specs' => 'Güç=10 kVA'];
        $this->post('/panel/urun', $data + ['photo' => UploadedFile::fake()->image('test.png', 2400, 1200)])->assertSessionDoesntHaveErrors();
        $path = Storage::disk('public')->path(DB::table('products')->value('photo'));
        $this->assertSame([1920, 960, IMAGETYPE_WEBP], array_slice(getimagesize($path), 0, 3));
        $this->assertDatabaseHas('products', ['price' => 50000, 'sale' => 45000]);
        $this->get('/panel/katalog/1')->assertOk();
        $this->get('/katalog?q=guclu')->assertSee('450,00');
        $this->get('/oneri?q=jenerator')->assertJsonCount(1);
        $this->get('/katalog?spec['.md5('Güç').']=20')->assertDontSee('Güçlü Jeneratör');
        $this->get('/urun/'.DB::table('products')->value('slug'))->assertSee('10 kVA');
        $this->post('/panel/urun/1', $data + ['previous' => 6])->assertSessionHasErrors('stock');
        $this->post('/panel/urun/1', array_replace($data, ['stock' => 4, 'previous' => 5]))->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('stock_movements', ['quantity' => -1]);
        $this->travel(2)->days();
        $this->get('/katalog')->assertSee('500,00')->assertDontSee('450,00');
    }

    public function test_taxonomy_cycle_and_report_range()
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'Süper Yönetici']));
        $this->post('/panel/tanim/categories', ['id' => 1, 'parent_id' => 2, 'name' => 'Ana grup'])->assertSessionHasErrors('parent_id');
        $this->post('/panel/tanim/categories', ['id' => 2, 'parent_id' => 1, 'name' => 'Yeni başlık', 'description' => 'Yeni açıklama'])->assertSessionDoesntHaveErrors();
        $this->get('/kategori/benzinli-jeneratorler')->assertOk()->assertSee('Yeni açıklama');
        $this->get('/panel/rapor?start=2026-01-01&end=2026-01-15')->assertOk()->assertSee('Günlük satış');
        $this->get('/panel/rapor?start=2026-01-15&end=2026-01-01')->assertSessionHasErrors('range');
    }
}

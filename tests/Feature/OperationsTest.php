<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'Süper Yönetici']));
    }

    public function test_import_preview_and_export()
    {
        DB::table('brands')->insert(['name' => 'Deneme', 'slug' => 'deneme']);
        $csv = "sku;name;brand;category_id;price;stock;vat;description\nS1;Yeni;Deneme;1;123.45;4;20;Test\nS1;Yeni;Deneme;1;100;4;20;Test";
        $response = $this->post('/panel/aktar', ['file' => UploadedFile::fake()->createWithContent('test.csv', $csv)])->assertOk()->assertSee('Tekrarlanan SKU');
        $this->assertDatabaseCount('products', 0);
        $this->post('/panel/aktar/onay', ['password' => 'password', 'key' => $response->viewData('key')])->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('products', ['sku' => 'S1', 'price' => 12345, 'active' => false]);
        foreach (['csv', 'xlsx', 'xml'] as $ext) {
            $file = $this->get('/panel/aktar/'.$ext)->assertOk()->streamedContent();
            $this->assertNotEmpty($file);
            $this->post('/panel/aktar', ['file' => UploadedFile::fake()->createWithContent('test.'.$ext, $file)])->assertOk()->assertViewHas('updates', 1);
        }
        DB::table('products')->update(['active' => true]);
        $this->assertStringContainsString('123.45 TRY', $this->get('/merchant.xml')->assertOk()->streamedContent());
        $this->assertStringContainsString('/urun/yeni-', $this->get('/sitemap.xml')->assertOk()->streamedContent());
        $this->get('/kategori/jeneratorler')->assertOk();
        $this->get('/marka/deneme')->assertOk();
    }

    public function test_admin_pages_and_mail_config()
    {
        foreach (['/panel/vitrin', '/panel/bildirim', '/panel/rapor', '/panel/aktar', '/iletisim', '/takip', '/panel/talepler'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->post('/panel/bildirim/smtp', ['password' => 'password', 'host' => 'smtp.example.org', 'port' => '465', 'username' => 'test', 'secret' => 'private-test-secret', 'sender' => 'test@example.org', 'label' => 'Test'])->assertSessionDoesntHaveErrors();
        $this->assertStringNotContainsString('private-test-secret', DB::table('settings')->value('smtp'));
        $this->get('/panel/bildirim')->assertDontSee('private-test-secret');
        $this->post('/panel/bildirim/analytics', ['password' => 'password', 'analytics' => 1]);
        $this->get('/')->assertOk();
        $this->get('/katalog')->assertOk();
        $this->assertDatabaseCount('visits', 1);
        $this->get('/not-found')->assertNotFound();
    }
}

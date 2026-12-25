<?php

namespace Tests\Feature;

use App\Jobs\Outreach;
use App\Models\User;
use App\Services\Coupon;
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
        $this->travel(61)->seconds();
        $preview = fn () => $this->post('/panel/aktar', ['skus' => 'S1', 'operation' => 'percent', 'amount' => '-10'])->assertOk()->viewData('key');
        $key = $preview();
        DB::table('products')->increment('stock');
        $this->post('/panel/aktar/onay', compact('key') + ['password' => 'password'])->assertSessionHasErrors('file');
        $this->assertDatabaseHas('products', ['price' => 12345]);
        $this->post('/panel/aktar/onay', ['key' => $preview(), 'password' => 'password'])->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('products', ['price' => 11111]);
        foreach (['seo', 'category', 'hide'] as $op) {
            $key = $this->post('/panel/aktar', ['skus' => 'S1', 'operation' => $op, 'category_id' => 2, 'seo_title' => 'Ürün {sku}', 'meta' => '{marka}'])->assertOk()->viewData('key');
            $this->post('/panel/aktar/onay', compact('key') + ['password' => 'password'])->assertSessionDoesntHaveErrors();
        }
        $this->assertDatabaseHas('products', ['seo_title' => 'Ürün S1', 'category_id' => 2, 'active' => false]);
    }

    public function test_navigation_and_metrics()
    {
        $this->post('/panel/vitrin/settings', ['navigation' => 'üst | Kötü | javascript:bad'])->assertSessionHasErrors('navigation');
        $this->post('/panel/vitrin/settings', ['navigation' => "üst | Ekipman seç | /katalog\nalt | Bize ulaş | /iletisim\nürünler | Güç kaynakları | /kategori/jeneratorler\nmobil | Mağaza | /katalog", 'measurement' => 'G-TEST123'])->assertSessionDoesntHaveErrors();
        $this->get('/')->assertOk()->assertSee('Ekipman seç')->assertSee('Bize ulaş')->assertSee('G-TEST123')->assertSee('Güç kaynakları');
        $this->get('/sepet')->assertDontSee('G-TEST123');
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

    public function test_campaign_and_consent()
    {
        $this->get('/panel/pazarlama')->assertOk();
        $u = User::factory()->create();
        $this->post('/panel/pazarlama', ['action' => 'draft', 'subject' => 'İzin testi', 'message' => 'Test', 'password' => 'password'])->assertSessionDoesntHaveErrors();
        DB::table('campaigns')->update(['sent_at' => now()]);
        $job = new Outreach($u->id, 'campaign', 1);
        $job->handle();
        $this->assertDatabaseCount('mail_records', 0);
        DB::table('users')->where('id', $u->id)->update(['marketing_consent' => now()->subHour()]);
        $job->handle();
        $job->handle();
        $this->assertTrue(Outreach::audience('İlk alışveriş')->where('id', $u->id)->exists());
        foreach (['Terk edilmiş sepet', 'Ödeme bekleyen', 'Önceki müşteriler'] as $segment) {
            $this->assertFalse(Outreach::audience($segment)->where('id', $u->id)->exists());
        }
        $this->get('/panel/pazarlama')->assertOk()->assertSee('İzin testi');
        $this->assertDatabaseCount('mail_records', 1);
        $this->assertDatabaseHas('mail_records', ['status' => 'Gönderildi']);
    }

    public function test_system_permissions_and_maintenance()
    {
        $this->get('/panel/sistem')->assertOk();
        $this->post('/panel/sistem', ['action' => 'redirect', 'source' => 'eski-adres', 'destination' => 'katalog', 'password' => 'password'])->assertRedirect();
        $this->get('/eski-adres')->assertStatus(301)->assertRedirect('/katalog');
        $this->post('/panel/yetki', ['password' => 'password', 'role' => 'Pazarlama Yetkilisi', 'abilities' => ['inventory']])->assertSessionDoesntHaveErrors();
        $this->post('/panel/sistem', ['action' => 'save', 'password' => 'password', 'maintenance' => 1])->assertSessionDoesntHaveErrors();
        $this->actingAs(User::factory()->create(['role' => 'Pazarlama Yetkilisi']));
        $this->get('/panel/katalog')->assertOk();
        $this->get('/panel/isletme')->assertForbidden();
        $this->get('/panel/sistem')->assertForbidden();
        $this->get('/')->assertStatus(503);
    }

    public function test_coupon_scope()
    {
        $user = auth()->user();
        $coupon = (object) ['amount' => 25, 'type' => 'Yüzde', 'sku' => null, 'category_id' => 1, 'brand' => 'Test', 'first_order' => true, 'customer_email' => $user->email, 'per_user' => 1, 'code' => 'ABC', 'cap' => 1500];
        $items = [['brand' => 'Test', 'category_id' => 1, 'qty' => 1, 'price' => 8000], ['brand' => 'Test', 'category_id' => 2, 'qty' => 1, 'price' => 12000]];
        $this->assertSame(1500, Coupon::discount($coupon, $items, 0));
        $coupon->cap = null;
        $this->assertSame(2000, Coupon::discount($coupon, $items, 0));
        $coupon->customer_email = 'other@example.org';
        $this->assertNull(Coupon::discount($coupon, $items, 0));
    }

    public function test_guide_visibility_and_seo()
    {
        $this->post('/panel/isletme/pages', ['title' => 'Kapasite seçimi', 'topic' => 'Teknik', 'body' => 'Deneme içeriği', 'show_menu' => 1, 'published' => 1, 'noindex' => 1])->assertSessionDoesntHaveErrors();
        $page = DB::table('pages')->where('topic', 'Teknik')->first();
        $this->get('/rehber?konu=Teknik')->assertOk()->assertSee('Kapasite seçimi');
        $this->get('/bilgi/'.$page->slug)->assertOk()->assertSee('noindex,follow');
        $this->assertStringNotContainsString('/bilgi/'.$page->slug, $this->get('/sitemap.xml')->streamedContent());
        $this->get('/')->assertOk()->assertSee('Kapasite seçimi');
    }
}

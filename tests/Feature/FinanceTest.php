<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private string $key;

    private string $iban = 'TR330006100519786457841326';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->key = bin2hex(random_bytes(32));
        config(['services.cinar' => $this->key]);
        $this->admin = User::factory()->create(['phone' => '905550000001', 'role' => 'Süper Yönetici']);
        DB::table('settings')->update(['chat' => '123456@g.us']);
        DB::table('banks')->insert(['bank' => 'Test', 'holder' => 'Test', 'iban' => $this->iban, 'approved' => true]);
    }

    private function bot($action, $arg = '', $overrides = [])
    {
        return $this->withToken($this->key)->postJson('/api/cinar', $overrides + compact('action', 'arg') + ['members' => $this->admin->phone, 'phone' => $this->admin->phone, 'group' => '123456@g.us'])->assertOk()->json();
    }

    private function requestCode()
    {
        return substr($this->bot('hesap', $this->iban)['message'], -12);
    }

    public function test_login_and_manual_bank_verification(): void
    {
        $this->get('/panel')->assertRedirect('/giris');
        $this->post('/giris', ['email' => $this->admin->email, 'password' => 'password'])->assertRedirect('/panel');
        $this->post('/panel', ['op' => 'bank', 'password' => 'password', 'bank' => 'Test', 'holder' => 'Test', 'iban' => 'TR000000000000000000000000', 'verified' => 1])->assertSessionHasErrors('iban');
        $code = $this->requestCode();
        $this->post('/panel', ['op' => 'revoke', 'id' => 1, 'password' => 'password'])->assertRedirect();
        $this->bot('onay', $code);
        $this->assertDatabaseHas('settings', ['bank_id' => null]);
        $this->assertDatabaseHas('banks', ['approved' => false]);
    }

    public function test_authority()
    {
        $this->postJson('/api/cinar', ['action' => 'ping'])->assertForbidden();
        $this->assertFalse($this->bot('durum', '', ['members' => '905550000001,905550000002'])['ok']);
        $this->assertFalse($this->bot('durum', '', ['group' => 'other'])['ok']);
        $this->actingAs(User::factory()->create())->get('/panel')->assertForbidden();
        $this->actingAs($this->admin)->get('/panel')->assertOk()->assertSee('Yeni ürün ekle');
        $this->post('/panel', ['op' => 'revoke', 'id' => 1, 'password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertDatabaseHas('banks', ['approved' => true]);
    }

    public function test_switch()
    {
        $first = $this->requestCode();
        $code = $this->requestCode();
        $this->bot('onay', $first);
        $this->assertDatabaseHas('settings', ['bank_id' => null]);
        $this->bot('onay', $code);
        $this->assertDatabaseHas('settings', ['bank_id' => 1]);
        $this->assertStringContainsString('geçersiz', $this->bot('onay', $code)['message']);
    }

    public function test_expired()
    {
        $code = $this->requestCode();
        $this->travel(6)->minutes();
        $this->bot('onay', $code);
        $this->assertDatabaseHas('settings', ['bank_id' => null]);
    }

    public function test_order()
    {
        Storage::fake('local');
        DB::table('pages')->whereIn('slug', ['mesafeli-satis', 'on-bilgilendirme'])->update(['published' => true, 'body' => 'Test']);
        $this->bot('onay', $this->requestCode());
        DB::table('products')->insert(['name' => 'Test', 'brand' => 'Test', 'sku' => 'test', 'price' => 12000, 'stock' => 2, 'vat' => 20, 'category_id' => 1, 'photo' => 'test.jpg', 'description' => 'test', 'slug' => 'test']);
        $this->get('/katalog')->assertOk();
        $this->get('/urun/test')->assertOk();
        $this->post('/sepet', ['id' => 1, 'qty' => 3])->assertSessionHasErrors('qty');
        $this->post('/sepet', ['id' => 1, 'qty' => 2])->assertRedirect('/sepet');
        $this->get('/sepet')->assertOk();
        $response = $this->post('/siparis', ['customer' => 'Test', 'email' => 'test@example.org', 'phone' => '905551234567', 'invoice' => 'Bireysel', 'city' => 'Tokat', 'district' => 'Merkez', 'postal' => '60100', 'neighborhood' => 'Test', 'checkout_id' => session('checkout_id'), 'address' => 'test', 'accepted' => '1', 'price' => 1]);
        $response->assertRedirect();
        $url = $response->headers->get('Location');
        $this->assertDatabaseHas('orders', ['total' => 24000, 'bank_id' => 1]);
        $this->assertDatabaseHas('products', ['stock' => 0]);
        DB::table('settings')->update(['bank_id' => null]);
        $this->get($url)->assertOk()->assertSee($this->iban);
        $this->get('/siparis/'.str_repeat('a', 64))->assertNotFound();
        $this->post($url, ['receipt' => UploadedFile::fake()->create('bad.txt', 10, 'text/plain')])->assertSessionHasErrors('receipt');
        $this->post($url, ['receipt' => UploadedFile::fake()->create('test.pdf', 10, 'application/pdf')])->assertRedirect();
        $this->assertDatabaseHas('orders', ['status' => 'Dekont Yüklendi']);
        $this->actingAs(User::factory()->create())->get('/panel/dekont/1')->assertForbidden();
        $this->actingAs($this->admin)->get('/panel/dekont/1')->assertOk();
        $this->post('/panel/dekont/1', ['password' => 'password', 'decision' => 'approve', 'version' => str_repeat('x', 64)])->assertStatus(409);
        $first = hash('sha256', DB::table('orders')->value('receipt'));
        $this->post('/panel/dekont/1', ['password' => 'password', 'decision' => 'reject', 'reason' => 'Tutar eksik', 'version' => $first])->assertRedirect();
        $this->post($url, ['receipt' => UploadedFile::fake()->image('new.jpg')])->assertRedirect();
        $this->get('/panel/dekont/1?history=1')->assertOk()->assertSee('Tutar eksik');
        $this->get('/panel/dekont/1?previous=1')->assertDownload();
        $this->get('/panel/dekont/1?previous=2')->assertNotFound();
        $this->get('/panel/dekont/1?preview=1')->assertOk();
        $this->travel(61)->seconds();
        $this->post('/panel/dekont/1', ['password' => 'password', 'decision' => 'approve', 'version' => $first])->assertStatus(409);
        $this->post('/panel/dekont/1', ['password' => 'password', 'decision' => 'review', 'version' => hash('sha256', DB::table('orders')->value('receipt'))])->assertRedirect();
        $this->assertDatabaseHas('orders', ['status' => 'Ödeme İnceleniyor']);
        $this->post('/panel/dekont/1', ['version' => hash('sha256', DB::table('orders')->value('receipt')), 'decision' => 'approve', 'password' => 'password'])->assertRedirect();
        $this->assertDatabaseHas('orders', ['status' => 'Ödeme Onaylandı']);
        $this->post('/panel/fatura/1', ['password' => 'password', 'invoice_file' => UploadedFile::fake()->create('invoice.pdf', 20, 'application/pdf')])->assertRedirect();
        $this->get($url.'?invoice=1')->assertDownload('HE-1.pdf');
        $this->get('/panel/isletme')->assertOk();
        $this->get('/panel')->assertOk();
        foreach (['Sipariş Hazırlanıyor', 'Kargoya Verildi', 'Teslim Edildi'] as $state) {
            $this->post('/panel/siparis/1', ['delivery' => $state, 'password' => 'password', 'tracking' => '123', 'carrier' => 'Test'])->assertRedirect();
            $this->assertDatabaseHas('orders', ['delivery' => $state]);
        }
        $this->post($url.'/iade', ['note' => 'Test'])->assertRedirect();
        $this->post('/panel/siparis/1', ['delivery' => 'İade Edildi', 'password' => 'password'])->assertRedirect();
        $this->post('/panel/siparis/1', ['delivery' => 'İade Edildi', 'password' => 'password'])->assertStatus(409);
        $this->assertDatabaseHas('products', ['stock' => 2]);
        $this->assertDatabaseCount('order_events', 11);
    }
}

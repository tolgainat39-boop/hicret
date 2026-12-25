<?php

namespace Tests\Feature;

use App\Jobs\StockNotice;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CommerceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        foreach (range(1, 5) as $n) {
            DB::table('products')->insert(['name' => 'Test '.$n, 'brand' => 'Test', 'sku' => 'test'.$n, 'price' => 10000, 'stock' => 2, 'vat' => 20, 'category_id' => 1, 'photo' => 'test.jpg', 'description' => 'test', 'slug' => 'test'.$n]);
        }
    }

    public function test_lists_and_account()
    {
        Notification::fake();
        $this->post('/liste/favorites/1')->assertRedirect();
        foreach (range(1, 4) as $id) {
            $this->post('/liste/compare/'.$id)->assertRedirect();
        }
        $this->post('/liste/compare/5')->assertSessionHasErrors('limit');
        $this->get('/liste/compare')->assertOk()->assertDontSee('Test 5');
        $this->post('/kayit', ['name' => 'Test', 'email' => 'example@example.org', 'password' => 'testing-local-123', 'password_confirmation' => 'testing-local-123'])->assertRedirect('/hesabim');
        $this->assertDatabaseHas('favorites', ['product_id' => 1, 'user_id' => 1]);
        Notification::assertSentTo(User::first(), VerifyEmail::class);
        $this->post('/adres', ['label' => 'Ev', 'city' => 'Tokat', 'district' => 'Merkez', 'postal' => '60100', 'phone' => '905551234567', 'address' => 'Test', 'neighborhood' => 'Test'])->assertSessionDoesntHaveErrors();
        $this->get('/hesabim')->assertOk()->assertSee('Ev');
        $this->get('/liste/favorites')->assertOk()->assertSee('Test 1');
        $this->get('/panel/isletme')->assertForbidden();
        $this->actingAs(User::factory()->create())->delete('/adres/1')->assertNotFound();
    }

    public function test_bundle_rules_and_combination()
    {
        $this->actingAs(User::factory()->create(['role' => 'Süper Yönetici']));
        foreach (['BUNDLE', 'SECOND', 'SOLO'] as $code) {
            $this->post('/panel/isletme/coupons', ['code' => $code, 'type' => 'Yüzde', 'amount' => 10, 'minimum' => 0, 'remaining' => 1, 'starts' => today()->toDateString(), 'ends' => today()->addDay()->toDateString(), 'bundle' => $code === 'BUNDLE' ? 'test1,test2' : null, 'combinable' => $code !== 'SOLO'])->assertSessionDoesntHaveErrors();
        }
        $this->post('/sepet', ['id' => 1, 'qty' => 1]);
        $apply = function ($codes) {
            $this->post('/sepet/secim', ['shipping' => 0, 'coupon' => $codes])->assertSessionDoesntHaveErrors();

            return $this->get('/sepet')->assertOk();
        };
        $apply('BUNDLE')->assertViewHas('discount', 0);
        $this->post('/sepet', ['id' => 2, 'qty' => 1]);
        $apply('BUNDLE, SECOND')->assertViewHas('discount', 3800);
        $apply('BUNDLE,SOLO')->assertViewHas('discount', 0);
        $apply('SECOND,SECOND')->assertViewHas('discount', 0);
        $this->post('/panel/isletme/coupons', ['code' => 'AUTO', 'automatic' => 1, 'type' => 'Yüzde', 'amount' => 15, 'minimum' => 0, 'remaining' => 2, 'starts' => today()->toDateString(), 'ends' => today()->addDay()->toDateString(), 'bundle' => 'test1,test2'])->assertSessionDoesntHaveErrors();
        $apply('')->assertViewHas('discount', 3000)->assertSee('Otomatik kampanya');
        $apply('SECOND')->assertViewHas('discount', 2000)->assertViewHas('automatic', false);
        $this->travel(2)->days();
        $apply('')->assertViewHas('discount', 0);
    }

    public function test_checkout_coupon_shipping_and_cancellation()
    {
        $admin = User::factory()->create(['role' => 'Süper Yönetici']);
        $this->actingAs($admin);
        DB::table('banks')->insert(['bank' => 'Test', 'holder' => 'Test', 'iban' => 'TR330006100519786457841326', 'approved' => true]);
        DB::table('settings')->update(['bank_id' => 1]);
        $this->post('/panel/isletme/coupons', ['code' => 'TEST', 'combinable' => 1, 'type' => 'Yüzde', 'amount' => 10, 'minimum' => 50, 'remaining' => 1, 'starts' => today()->toDateString(), 'ends' => today()->addDay()->toDateString()])->assertRedirect();
        $this->post('/panel/isletme/coupons', ['code' => 'SHIP', 'type' => 'Kargo', 'combinable' => 1, 'amount' => 0, 'minimum' => 0, 'remaining' => 1, 'starts' => today()->toDateString(), 'ends' => today()->addDay()->toDateString()])->assertSessionDoesntHaveErrors();
        $this->post('/panel/isletme/shipping', ['name' => 'Test taşıma', 'city' => 'Tokat', 'districts' => 'Merkez, Erbaa', 'fee' => 20, 'minimum' => 0])->assertRedirect();
        $this->post('/sepet', ['id' => 1, 'qty' => 2]);
        $this->post('/sepet/secim', ['shipping' => 1, 'coupon' => 'test,ship']);
        $this->get('/sepet')->assertSee('yayımlandıktan');
        foreach ([1, 2] as $id) {
            $this->post('/panel/isletme/pages', ['id' => $id, 'title' => 'Test', 'body' => 'Test', 'published' => 1])->assertRedirect();
        }
        $this->get('/sepet')->assertOk()->assertSee('200,00');
        $data = ['phone' => '905551234567', 'customer' => 'Test', 'email' => $admin->email, 'invoice' => 'Kurumsal', 'city' => 'Tokat', 'district' => 'Merkez', 'postal' => '60100', 'neighborhood' => 'Test', 'checkout_id' => session('checkout_id'), 'address' => 'Test', 'accepted' => '1'];
        $this->post('/siparis', $data)->assertSessionHasErrors('business');
        $data += ['business' => 'Test', 'tax_no' => '1234567890', 'tax_office' => 'Test', 'billing' => 'Test'];
        $this->post('/siparis', array_replace($data, ['district' => 'Kadıköy']))->assertSessionHasErrors('district');
        $this->post('/siparis', array_replace($data, ['district' => 'Turhal']))->assertSessionHasErrors('shipping');
        $this->post('/siparis', $data)->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('orders', ['total' => 18000, 'discount' => 4000, 'fee' => 2000]);
        $this->assertDatabaseHas('coupons', ['remaining' => 0]);
        $this->post('/siparis', $data)->assertSessionHasErrors('cart');
        $this->post('/panel/siparis/1', ['delivery' => 'İptal Edildi', 'password' => 'password'])->assertRedirect();
        $this->assertSame(2, DB::table('coupons')->where('remaining', 1)->count());
        $this->assertDatabaseHas('products', ['id' => 1, 'stock' => 2]);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_quote_order_and_moderation()
    {
        $admin = User::factory()->create(['role' => 'Süper Yönetici']);
        $buyer = User::factory()->create();
        DB::table('products')->where('id', 1)->update(['quotable' => true, 'purchasable' => false]);
        DB::table('banks')->insert(['bank' => 'Test', 'holder' => 'Test', 'iban' => 'TR330006100519786457841326', 'approved' => true]);
        DB::table('settings')->update(['bank_id' => 1]);
        DB::table('pages')->whereIn('id', [1, 2])->update(['published' => true, 'body' => 'Test']);
        $this->actingAs($buyer);
        $url = $this->post('/talep', ['kind' => 'Teklif', 'name' => 'Test', 'company' => 'Test', 'city' => 'Tokat', 'phone' => '905551234567', 'email' => $buyer->email, 'product_id' => 1, 'qty' => 2])->assertSessionDoesntHaveErrors()->headers->get('Location');
        $this->get($url)->assertOk();
        $this->get($url.'?pdf=1')->assertNotFound();
        \Storage::fake('local');
        $this->post('/yorum/1', ['photo' => UploadedFile::fake()->image('image.jpg'), 'rating' => 4, 'body' => 'Deneme yorumu'])->assertRedirect();
        $this->get('/urun/test1')->assertDontSee('Deneme yorumu')->assertDontSee('aggregateRating');
        $this->get('/yorum/1/fotograf')->assertNotFound();
        $this->actingAs($admin)->get('/panel/talepler')->assertOk();
        $this->get('/yorum/1/fotograf')->assertOk();
        $revision = DB::table('reviews')->value('revision');
        $this->post('/panel/yorum/1', ['revision' => $revision, 'state' => 'Yayında'])->assertRedirect();
        $this->post('/panel/yorum/1', ['revision' => $revision, 'state' => 'Spam'])->assertStatus(409);
        $this->actingAs($buyer)->get('/yorum/1/fotograf')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->actingAs($admin)->get('/urun/test1')->assertSee('aggregateRating');
        $this->get('/urun/test1')->assertSee('Deneme yorumu')->assertDontSee('Doğrulanmış alışveriş');
        $this->post('/panel/talepler/1', ['lines' => [['sku' => 'test1', 'unit' => '12.50', 'qty' => 1]], 'unit' => 99, 'fee' => 25, 'discount' => 13, 'expires' => today()->addDay()->toDateString(), 'answer' => 'Test'])->assertSessionHasErrors('lines');
        $this->post('/panel/talepler/1', ['lines' => [['sku' => 'test2', 'unit' => '12.50', 'qty' => 2]], 'unit' => '99', 'fee' => 25, 'discount' => 13, 'expires' => today()->addDay()->toDateString(), 'answer' => 'Test'])->assertSessionDoesntHaveErrors();
        $this->actingAs($buyer)->get($url.'?pdf=1')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->post($url, ['decision' => 'accept'])->assertRedirect('/sepet');
        $this->get($url)->assertSee('235,00')->assertSee('test2');
        $this->get('/sepet')->assertSee('235,00');
        $this->post('/sepet', ['id' => 2, 'qty' => 1])->assertSessionHasErrors('cart');
        $this->post('/siparis', ['phone' => '905551234567', 'customer' => 'Test', 'email' => $buyer->email, 'invoice' => 'Bireysel', 'city' => 'Tokat', 'district' => 'Merkez', 'postal' => '60100', 'neighborhood' => 'Test', 'checkout_id' => session('checkout_id'), 'address' => 'Test', 'accepted' => '1'])->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('orders', ['total' => 23500]);
        $this->assertDatabaseHas('products', ['stock' => 0, 'id' => 2]);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->post($url, ['decision' => 'accept'])->assertStatus(409);
    }

    public function test_manual_draft_weight_delivery_and_stock_subscription()
    {
        $admin = User::factory()->create(['role' => 'Süper Yönetici']);
        $this->actingAs($admin);
        DB::table('products')->where('id', 1)->update(['kg' => '2.100', 'surcharge' => 500]);
        $this->get('/panel/manuel')->assertOk();
        $this->post('/panel/manuel', ['email' => 'buyer@example.org', 'items' => 'test1=2', 'password' => 'password'])->assertSessionHas('draftUrl');
        $url = session('draftUrl');
        $this->post('/panel/isletme/shipping', ['name' => 'Taşıma', 'per_kg' => 10, 'city' => 'Tokat', 'fee' => 25, 'minimum' => 0])->assertSessionDoesntHaveErrors();
        $this->post('/cikis');
        $this->get($url)->assertOk();
        $this->post($url, ['email' => 'wrong@example.org'])->assertSessionHasErrors('cart');
        $this->post($url, ['email' => 'buyer@example.org'])->assertRedirect('/sepet');
        $this->post('/sepet/secim', ['shipping' => 1])->assertRedirect();
        $this->get('/sepet')->assertViewHas('fee', 8500)->assertViewHas('total', 28500);
        DB::table('products')->where('id', 2)->update(['stock' => 0]);
        $this->actingAs(User::factory()->create())->post('/stok/2')->assertRedirect();
        $this->assertDatabaseHas('stock_alerts', ['product_id' => 2, 'sent_at' => null]);
        DB::table('products')->where('id', 2)->update(['stock' => 1]);
        (new StockNotice(1))->handle();
        $this->assertNotNull(DB::table('stock_alerts')->value('sent_at'));
    }
}

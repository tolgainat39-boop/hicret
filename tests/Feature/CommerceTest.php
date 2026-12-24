<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->get('/hesabim')->assertOk();
        $this->get('/liste/favorites')->assertOk()->assertSee('Test 1');
        $this->get('/panel/isletme')->assertForbidden();
    }

    public function test_checkout_coupon_shipping_and_cancellation()
    {
        $admin = User::factory()->create(['role' => 'Süper Yönetici']);
        $this->actingAs($admin);
        DB::table('banks')->insert(['bank' => 'Test', 'holder' => 'Test', 'iban' => 'TR330006100519786457841326', 'approved' => true]);
        DB::table('settings')->update(['bank_id' => 1]);
        $this->post('/panel/isletme/coupons', ['code' => 'TEST', 'type' => 'Yüzde', 'amount' => 10, 'minimum' => 50, 'remaining' => 1, 'starts' => today()->toDateString(), 'ends' => today()->addDay()->toDateString()])->assertRedirect();
        $this->post('/panel/isletme/shipping', ['name' => 'Test taşıma', 'fee' => 20, 'minimum' => 0])->assertRedirect();
        $this->post('/sepet', ['id' => 1, 'qty' => 2]);
        $this->post('/sepet/secim', ['shipping' => 1, 'coupon' => 'test']);
        $this->get('/sepet')->assertSee('yayımlandıktan');
        foreach ([1, 2] as $id) {
            $this->post('/panel/isletme/pages', ['id' => $id, 'title' => 'Test', 'body' => 'Test', 'published' => 1])->assertRedirect();
        }
        $this->get('/sepet')->assertOk()->assertSee('200,00');
        $data = ['phone' => '905551234567', 'customer' => 'Test', 'email' => $admin->email, 'invoice' => 'Kurumsal', 'city' => 'Tokat', 'district' => 'Merkez', 'postal' => '60100', 'neighborhood' => 'Test', 'checkout_id' => session('checkout_id'), 'address' => 'Test', 'accepted' => '1'];
        $this->post('/siparis', $data)->assertSessionHasErrors('business');
        $data += ['business' => 'Test', 'tax_no' => '1234567890', 'tax_office' => 'Test', 'billing' => 'Test'];
        $this->post('/siparis', array_replace($data, ['district' => 'Kadıköy']))->assertSessionHasErrors('district');
        $this->post('/siparis', $data)->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('orders', ['total' => 20000, 'discount' => 2000, 'fee' => 2000]);
        $this->assertDatabaseHas('coupons', ['remaining' => 0]);
        $this->post('/siparis', $data)->assertSessionHasErrors('cart');
        $this->post('/panel/siparis/1', ['delivery' => 'İptal Edildi', 'password' => 'password'])->assertRedirect();
        $this->assertDatabaseHas('coupons', ['remaining' => 1]);
        $this->assertDatabaseHas('products', ['id' => 1, 'stock' => 2]);
        $this->assertDatabaseCount('orders', 1);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_permissions()
    {
        $all = array_keys(Access::ABILITIES);
        foreach (['Süper Yönetici' => $all, 'Yönetici' => array_diff($all, ['payment']), 'Muhasebe Yetkilisi' => ['payment'], 'Ürün Yetkilisi' => ['inventory'], 'Sipariş Yetkilisi' => ['shipping'], 'Müşteri Destek Yetkilisi' => ['tickets'], 'Pazarlama Yetkilisi' => ['coupons'], 'Müşteri' => []] as $role => $allowed) {
            $user = User::factory()->create(['role' => $role]);
            foreach ($all as $ability) {
                $this->assertSame(in_array($ability, $allowed, true), $user->can($ability), $role.' '.$ability);
            }
            if ($role !== 'Süper Yönetici') {
                $this->actingAs($user)->post('/panel/sistem', ['action' => 'restore'])->assertForbidden();
            }
        }
    }

    public function test_otp_and_role_boundaries()
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'Süper Yönetici']);
        $user = User::factory()->create();
        $this->actingAs($admin)->get('/panel/roller')->assertOk();
        $this->post('/panel/roller', ['role' => 'Sipariş Yetkilisi', 'id' => $user->id, 'password' => 'password'])->assertRedirect();
        $this->post('/guvenlik', ['password' => 'password', 'action' => 'start'])->assertRedirect();
        $key = session('setup.key');
        $otp = new Google2FA;
        $code = $otp->getCurrentOtp($key);
        $this->post('/guvenlik', ['password' => 'password', 'action' => 'enable', 'otp' => $code])->assertSessionDoesntHaveErrors();
        $codes = decrypt(session('recovery'));
        $this->assertCount(8, $codes);
        $this->assertNotNull($admin->refresh()->otp_secret);
        $this->post('/cikis');
        $credentials = ['email' => $admin->email, 'password' => 'password'];
        $this->post('/giris', $credentials)->assertSessionHasErrors('email');
        $this->post('/giris', $credentials + ['otp' => $code])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/giris', $credentials + ['otp' => $otp->oathTotp($key, $otp->getTimestamp() + 1)])->assertRedirect('/panel');
        $this->post('/cikis');
        $this->post('/giris', $credentials + ['otp' => $codes[0]])->assertRedirect('/panel');
        $this->assertDatabaseCount('recovery_codes', 7);
        $this->post('/guvenlik', ['password' => 'password', 'action' => 'disable', 'otp' => $codes[0]])->assertSessionHasErrors('otp');
        $this->post('/guvenlik', ['password' => 'password', 'action' => 'disable', 'otp' => $codes[1]])->assertSessionDoesntHaveErrors();
        $this->assertDatabaseCount('recovery_codes', 0);
        $this->actingAs($user->refresh())->get('/panel')->assertOk();
        $this->get('/panel/roller')->assertForbidden();
        $this->get('/panel/katalog')->assertForbidden();
    }
}

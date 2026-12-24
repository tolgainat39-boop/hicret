<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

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
        $this->assertNotNull($admin->refresh()->otp_secret);
        $this->post('/cikis');
        $credentials = ['email' => $admin->email, 'password' => 'password'];
        $this->post('/giris', $credentials)->assertSessionHasErrors('email');
        $this->post('/giris', $credentials + ['otp' => $code])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/giris', $credentials + ['otp' => $otp->oathTotp($key, $otp->getTimestamp() + 1)])->assertRedirect('/panel');
        $this->actingAs($user->refresh())->get('/panel')->assertOk();
        $this->get('/panel/roller')->assertForbidden();
        $this->get('/panel/katalog')->assertForbidden();
    }
}

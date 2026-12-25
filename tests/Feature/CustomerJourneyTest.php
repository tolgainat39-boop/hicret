<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\EmailVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_notification_templates_and_reset_flow(): void
    {
        $this->withoutVite();
        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport();
        $email = 'buyer@example.org';
        $this->post('/kayit', ['email' => $email, 'name' => 'Test', 'password' => 'local-example-123', 'password_confirmation' => 'local-example-123'])->assertRedirect('/hesabim');
        $mail = fn () => $messages->messages()->last()->getOriginalMessage()->getHtmlBody();
        $this->assertCount(1, $messages->messages());
        $this->assertStringContainsString('/dogrula/', $mail());
        $this->assertMatchesRegularExpression('/Doğrulama kodunuz: [0-9]{6}/', $mail());
        preg_match('/Doğrulama kodunuz: ([0-9]{6})/', $mail(), $first);
        $this->post('/dogrula')->assertSessionHasNoErrors();
        preg_match('/Doğrulama kodunuz: ([0-9]{6})/', $mail(), $second);
        $this->assertCount(2, $messages->messages());
        if ($first[1] !== $second[1]) {
            $this->post('/dogrula/kod', ['code' => $first[1]])->assertSessionHasErrors('code');
        }
        $this->post('/dogrula/kod', ['code' => $second[1]])->assertRedirect('/hesabim');
        $this->assertTrue(User::first()->hasVerifiedEmail());
        $this->assertCount(3, $messages->messages());
        $this->assertStringContainsString('/hesabim', $mail());
        $this->post('/takip', ['email' => $email])->assertSessionHasNoErrors();
        $this->assertCount(4, $messages->messages());
        $this->assertSame(1, preg_match('~/parola/([a-zA-Z0-9]+)\?email=~', $mail(), $match));
        $this->post('/parola', ['email' => $email, 'token' => $match[1], 'password' => 'another-example-123', 'password_confirmation' => 'another-example-123'])->assertRedirect('/giris');
        $this->assertCount(5, $messages->messages());
        $this->assertStringContainsString('Parolanız değiştirildi', $mail());
    }

    public function test_signed_verification_link_sends_one_welcome_message(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->post('/dogrula')->assertSessionHasNoErrors();
        $transport = app('mail.manager')->mailer('array')->getSymfonyTransport();
        $html = $transport->messages()->first()->getOriginalMessage()->getHtmlBody();
        $this->assertSame(1, preg_match('~href="([^"]+/dogrula/[^"]+)"~', $html, $match));
        $link = html_entity_decode($match[1]);
        $this->get($link)->assertRedirect('/hesabim');
        $this->get($link)->assertRedirect('/hesabim');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertCount(2, $transport->messages());
    }

    public function test_code_expires_and_cannot_verify_another_account(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $code = EmailVerification::issue($user);
        $this->actingAs($other)->post('/dogrula/kod', compact('code'))->assertSessionHasErrors('code');
        $this->travel(11)->minutes();
        $this->actingAs($user)->post('/dogrula/kod', compact('code'))->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_brand_creation_and_search_metadata(): void
    {
        $this->withoutVite();
        $this->get('/')->assertOk()->assertSee('Jeneratör, Hava Kompresörü')->assertSee('name="description"', false);
        $this->get('/kategori/jeneratorler')->assertOk()->assertSee('kalkış akımını')->assertSee('BreadcrumbList')->assertSee('rel="canonical"', false)->assertDontSee('noindex,follow');
        $this->get('/kategori/jeneratorler?stock=1')->assertSee('noindex,follow');
        $this->get('/bilgi/jenerator-gucu-kva-kw-hesabi')->assertOk()->assertSee('15 kVA');
        $this->assertStringContainsString('/bilgi/hava-kompresoru-debi-ve-tank-secimi', $this->get('/sitemap.xml')->streamedContent());
        $path = '/panel/tanim/brands';
        $this->actingAs(User::factory()->create())->postJson($path, ['name' => 'Örnek'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'Ürün Yetkilisi']))->get('/panel/katalog?bolum=yeni')->assertSee('Yeni marka ekle');
        $this->postJson($path, ['name' => 'Örnek'])->assertCreated()->assertJsonPath('name', 'Örnek');
        $this->postJson($path, ['name' => 'Örnek'])->assertUnprocessable();
        $this->assertSame(1, DB::table('brands')->where('name', 'Örnek')->count());
        $this->get('/marka/ornek')->assertOk()->assertSee('Örnek Modelleri');
    }
}

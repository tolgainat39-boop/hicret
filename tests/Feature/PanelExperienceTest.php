<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Communications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_delivery_is_scoped_to_test_address(): void
    {
        $this->withoutVite();
        config(['mail.default' => 'array']);
        $url = '/panel/bildirim/deneme';
        $this->actingAs(User::factory()->create(['role' => 'Yönetici']))->postJson($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'Süper Yönetici']))->get('/panel/bildirim?bolum=test')->assertOk()->assertSee('Test alıcısı');
        $this->postJson($url, ['email' => 'invalid'])->assertUnprocessable();
        $ids = DB::table('templates')->pluck('id');
        $this->assertNotEmpty($ids);
        foreach ($ids as $id) {
            $this->postJson($url, ['email' => 'qa@example.org', 'template' => $id])->assertOk()->assertJsonPath('ok', true);
        }
        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount($ids->count(), $messages);
        foreach ($messages as $sent) {
            $this->assertCount(1, $sent->getEnvelope()->getRecipients());
            $this->assertSame('qa@example.org', $sent->getEnvelope()->getRecipients()[0]->getAddress());
            $this->assertStringStartsWith('[TEST]', $sent->getOriginalMessage()->getSubject());
        }
    }

    public function test_local_submission_requires_starttls(): void
    {
        Communications::applySmtp(['port' => 587, 'secret' => 'dummy', 'local' => true] + Communications::mailProfile());
        $transport = app('mail.manager')->mailer('smtp')->getSymfonyTransport();
        $this->assertSame(587, $transport->getStream()->getPort());
        $this->assertSame('127.0.0.1', $transport->getStream()->getHost());
        $this->assertTrue($transport->isTlsRequired());
    }

    public function test_local_smtp_checks_domain_certificate(): void
    {
        $profile = Communications::mailProfile();
        Communications::applySmtp($profile + ['secret' => 'dummy', 'local' => true]);
        $stream = app('mail.manager')->mailer('smtp')->getSymfonyTransport()->getStream();
        $this->assertSame('127.0.0.1', $stream->getHost());
        $this->assertSame($profile['host'], $stream->getStreamOptions()['ssl']['peer_name']);
        $this->assertTrue($stream->getStreamOptions()['ssl']['verify_peer_name']);
    }
}

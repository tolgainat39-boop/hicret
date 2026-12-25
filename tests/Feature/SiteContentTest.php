<?php

namespace Tests\Feature;

use App\Services\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_publication_and_terms(): void
    {
        $this->withoutVite();
        $this->get('/bilgi/hakkimizda')->assertOk()->assertSee('0289001422700016');
        $this->get('/iletisim')->assertOk()->assertSee('destek@hicretendustri.com');
        $this->get('/bilgi/sss')->assertOk()->assertDontSee('## ');
        $this->get('/bilgi/mesafeli-satis')->assertNotFound();
        $this->get('/rehber')->assertSee('Portatif jeneratör');
        $this->publish(true);
        foreach (SiteContent::LEGAL as $slug) {
            $this->get('/bilgi/'.$slug)->assertOk()->assertDontSee('{tasiyici}')->assertDontSee('{oturum}')->assertSee('0289001422700016');
        }
        $this->get('/bilgi/on-bilgilendirme')->assertSee('Test Taşıma');
        $this->get('/')->assertSee('/bilgi/cerez');
        $this->assertStringContainsString('/bilgi/kvkk', $this->get('/sitemap.xml')->streamedContent());
        $this->artisan('hicret:icerik')->assertSuccessful();
    }

    public function test_declining_review_and_existing_edits(): void
    {
        $this->publish(false);
        $this->assertDatabaseHas('pages', ['slug' => 'cerez', 'published' => false]);
        DB::table('pages')->where('slug', 'kvkk')->update(['body' => 'Özel metin']);
        $this->publish(true);
        $this->assertDatabaseHas('pages', ['slug' => 'kvkk', 'published' => false, 'body' => 'Özel metin']);
    }

    private function publish(bool $consent): void
    {
        $this->artisan('hicret:icerik')
            ->expectsQuestion('Firmanın müşteriler için telefon numarası', '05000000000')
            ->expectsQuestion('Tüketici iadelerinde ücretsiz gönderim için anlaşmalı taşıyıcı adı', 'Test Taşıma')
            ->expectsConfirmation('Metinleri firma adına inceleyip onayladınız mı? Yayına alınsın mı?', $consent ? 'yes' : 'no')
            ->assertSuccessful();
    }
}

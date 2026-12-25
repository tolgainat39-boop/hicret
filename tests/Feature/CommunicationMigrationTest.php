<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommunicationMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_retry_preserves_existing_settings_and_templates(): void
    {
        DB::table('settings')->where('id', 1)->update(['analytics' => true]);
        DB::table('templates')->where('state', 'Ödeme Bekleniyor')->update(['subject' => 'Özel başlık']);
        $count = DB::table('templates')->count();
        $migration = require database_path('migrations/2026_01_07_000001_communication.php');
        $migration->up();
        $this->assertDatabaseCount('templates', $count);
        $this->assertDatabaseHas('templates', ['state' => 'Ödeme Bekleniyor', 'subject' => 'Özel başlık']);
        $this->assertDatabaseHas('settings', ['id' => 1, 'analytics' => true]);
    }
}

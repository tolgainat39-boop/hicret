<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL can commit the preceding ALTER statements before a later CREATE fails.
        if (! Schema::hasColumn('settings', 'smtp')) {
            Schema::table('settings', fn (Blueprint $t) => $t->text('smtp')->nullable());
        }
        if (! Schema::hasColumn('settings', 'analytics')) {
            Schema::table('settings', fn (Blueprint $t) => $t->boolean('analytics')->default(false));
        }
        if (! Schema::hasColumn('users', 'marketing_consent')) {
            Schema::table('users', fn (Blueprint $t) => $t->timestamp('marketing_consent')->nullable());
        }
        if (! Schema::hasTable('alerts')) {
            Schema::create('alerts', function (Blueprint $t) {
                $t->id();
                $t->string('title');
                $t->string('path');
                $t->timestamp('read_at')->nullable()->index();
                $t->timestamp('created_at')->useCurrent();
            });
        }
        if (! Schema::hasTable('templates')) {
            Schema::create('templates', function (Blueprint $t) {
                $t->id();
                $t->string('state')->unique();
                $t->string('subject');
                $t->text('body');
            });
        }
        foreach (['Ödeme Bekleniyor', 'Dekont Yüklendi', 'Ödeme Onaylandı', 'Ödeme Reddedildi', 'Sipariş Hazırlanıyor', 'Kargoya Verildi', 'Teslim Edildi', 'İptal Edildi', 'İade Talebi Oluşturuldu', 'İade Edildi'] as $state) {
            if (DB::table('templates')->where('state', $state)->exists()) {
                continue;
            }
            DB::table('templates')->insert(['state' => $state, 'subject' => '{firma} · {siparis} · {durum}', 'body' => 'Merhaba {isim}, {siparis} numaralı siparişinizin durumu {durum} olarak güncellendi.']);
        }
        if (! Schema::hasTable('visits')) {
            Schema::create('visits', function (Blueprint $t) {
                $t->string('visitor', 64)->primary();
                $t->string('page');
                $t->string('device');
                $t->string('browser');
                $t->string('source')->nullable();
                $t->date('day')->index();
                $t->timestamp('seen')->useCurrent()->index();
            });
        }
        if (! Schema::hasTable('baskets')) {
            Schema::create('baskets', function (Blueprint $t) {
                $t->string('reference', 64)->primary();
                $t->foreignId('user_id')->nullable()->constrained();
                $t->json('items');
                $t->timestamp('created_at')->useCurrent();
                $t->timestamp('updated_at')->useCurrent()->index();
                $t->timestamp('reminded')->nullable();
            });
        }
    }
};

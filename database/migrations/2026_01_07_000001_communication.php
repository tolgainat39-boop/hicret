<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $t) {
            $t->text('smtp')->nullable();
            $t->boolean('analytics')->default(false);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('marketing_consent')->nullable();
        });
        Schema::create('alerts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('path');
            $t->timestamp('read_at')->nullable()->index();
            $t->timestamp('created_at');
        });
        Schema::create('templates', function (Blueprint $t) {
            $t->id();
            $t->string('state')->unique();
            $t->string('subject');
            $t->text('body');
        });
        foreach (['Ödeme Bekleniyor', 'Dekont Yüklendi', 'Ödeme Onaylandı', 'Ödeme Reddedildi', 'Sipariş Hazırlanıyor', 'Kargoya Verildi', 'Teslim Edildi', 'İptal Edildi', 'İade Talebi Oluşturuldu', 'İade Edildi'] as $state) {
            DB::table('templates')->insert(['state' => $state, 'subject' => '{firma} · {siparis} · {durum}', 'body' => 'Merhaba {isim}, {siparis} numaralı siparişinizin durumu {durum} olarak güncellendi.']);
        }
        Schema::create('visits', function (Blueprint $t) {
            $t->string('visitor', 64)->primary();
            $t->string('page');
            $t->string('device');
            $t->string('browser');
            $t->string('source')->nullable();
            $t->date('day')->index();
            $t->timestamp('seen')->index();
        });
        Schema::create('baskets', function (Blueprint $t) {
            $t->string('reference', 64)->primary();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->json('items');
            $t->timestamp('created_at');
            $t->timestamp('updated_at')->index();
            $t->timestamp('reminded')->nullable();
        });
    }
};

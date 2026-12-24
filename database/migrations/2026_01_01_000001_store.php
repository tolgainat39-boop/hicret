<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('Müşteri');
            $t->string('phone')->nullable()->unique();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('company');
            $t->string('address');
            $t->string('tax');
            $t->string('mersis');
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('whatsapp')->nullable();
            $t->string('chat')->nullable();
            $t->unsignedBigInteger('bank_id')->nullable();
        });
        DB::table('settings')->insert(['title' => 'Hicret Endüstri', 'company' => 'Hicret Makine ve Endüstriyel Ekipmanlar LTD ŞTİ', 'address' => 'Yeşilırmak Mah. Mehmet Şahin Blv. No:10 Merkez-Tokat', 'tax' => 'Tokat 2890014227', 'mersis' => '0289001422700016']);
        Schema::create('banks', function (Blueprint $t) {
            $t->id();
            $t->string('bank');
            $t->string('holder');
            $t->string('iban')->unique();
            $t->boolean('approved')->default(false);
        });
        Schema::create('switches', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->foreignId('bank_id')->constrained();
            $t->unsignedBigInteger('requester');
            $t->unsignedBigInteger('approver')->nullable();
            $t->timestamp('created_at');
            $t->boolean('closed')->default(false)->index();
        });
        Schema::create('audit', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('actor');
            $t->string('event');
            $t->timestamp('created_at');
        });
    }
};

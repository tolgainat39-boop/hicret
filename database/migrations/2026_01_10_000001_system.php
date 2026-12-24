<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $t) {
            $t->boolean('daily_backup')->default(false);
            $t->unsignedSmallInteger('keep_days')->nullable();
            $t->boolean('sales_enabled')->default(true);
            $t->boolean('guest_orders')->default(true);
            $t->boolean('registration')->default(true);
            $t->boolean('maintenance')->default(false);
            $t->string('verification')->nullable();
        });
        Schema::create('backups', function (Blueprint $t) {
            $t->id();
            $t->string('status');
            $t->string('folder')->nullable()->unique();
            $t->unsignedBigInteger('bytes')->nullable();
            $t->timestamps();
        });
        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('source')->unique();
            $t->string('destination');
        });
    }
};

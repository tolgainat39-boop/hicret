<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('invoice_file')->nullable();
        });
        Schema::create('addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            foreach (['label', 'city', 'district', 'neighborhood', 'postal', 'phone'] as $key) {
                $t->string($key);
            }
            $t->text('address');
            $t->timestamps();
        });
    }
};

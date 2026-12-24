<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->timestamp('created_at');
            $t->timestamp('sent_at')->nullable();
            $t->unique(['product_id', 'user_id']);
        });
        Schema::create('drafts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor')->constrained('users');
            $t->string('email');
            $t->string('token')->unique();
            $t->json('items');
            $t->timestamp('created_at');
            $t->foreignId('order_id')->nullable()->unique()->constrained();
        });
    }
};

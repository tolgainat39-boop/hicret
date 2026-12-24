<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $t) {
            $t->id();
            $t->string('kind')->index();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->foreignId('product_id')->nullable()->constrained();
            $t->foreignId('order_id')->nullable()->unique()->constrained();
            $t->string('name');
            $t->string('email');
            $t->string('phone')->nullable();
            $t->string('company')->nullable();
            $t->string('city')->nullable();
            $t->unsignedInteger('qty')->nullable();
            $t->text('message')->nullable();
            $t->string('state')->default('Yeni')->index();
            $t->string('token')->unique();
            $t->text('access');
            $t->text('answer')->nullable();
            $t->unsignedBigInteger('unit')->nullable();
            $t->unsignedBigInteger('discount')->nullable();
            $t->unsignedBigInteger('fee')->nullable();
            $t->date('expires')->nullable();
            $t->timestamps();
        });
        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->unsignedTinyInteger('rating');
            $t->text('body');
            $t->text('answer')->nullable();
            $t->string('state')->default('Yeni')->index();
            $t->boolean('verified')->default(false);
            $t->timestamps();
            $t->unique(['user_id', 'product_id']);
        });
    }
};

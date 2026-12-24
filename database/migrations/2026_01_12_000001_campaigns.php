<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $t) {
            $t->unsignedInteger('per_user')->nullable();
            $t->unsignedBigInteger('cap')->nullable();
            $t->boolean('first_order')->default(false);
            $t->string('sku')->nullable();
            $t->string('brand')->nullable();
            $t->foreignId('category_id')->nullable()->constrained();
            $t->string('customer_email')->nullable();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->index(['user_id', 'coupon']);
            $t->timestamp('reminded')->nullable();
        });
        Schema::table('settings', function (Blueprint $t) {
            $t->unsignedInteger('reminder_hours')->nullable();
        });
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('subject');
            $t->text('message');
            $t->timestamp('created_at');
            $t->timestamp('sent_at')->nullable();
        });
        Schema::create('mail_records', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->unique();
            $t->string('status');
            $t->timestamp('created_at');
        });
    }
};

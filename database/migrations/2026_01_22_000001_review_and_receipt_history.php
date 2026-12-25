<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $t) {
            $t->string('photo')->nullable();
            $t->string('revision', 32)->nullable();
            $t->index(['product_id', 'state', 'id']);
        });
        Schema::create('rejected_receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->string('path')->unique();
            $t->text('reason')->nullable();
            $t->timestamp('rejected_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rejected_receipts');
        Schema::table('reviews', function (Blueprint $t) {
            $t->dropIndex(['product_id', 'state', 'id']);
            $t->dropColumn(['photo', 'revision']);
        });
    }
};

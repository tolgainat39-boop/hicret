<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->decimal('kg', 10, 3)->nullable();
            $t->string('dimensions')->nullable();
            $t->string('origin')->nullable();
            $t->string('video')->nullable();
            $t->string('catalog_pdf')->nullable();
            $t->boolean('freight_quote')->default(false);
            $t->unsignedBigInteger('surcharge')->default(0);
            $t->unsignedBigInteger('cost')->nullable();
        });
        Schema::table('shipping', function (Blueprint $t) {
            $t->unsignedBigInteger('per_kg')->default(0);
            $t->string('city')->nullable();
            $t->string('eta')->nullable();
            $t->string('tracking_url')->nullable();
        });
    }
};

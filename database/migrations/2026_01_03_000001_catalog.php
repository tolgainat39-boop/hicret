<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('logo')->nullable();
        });
        foreach (DB::table('products')->distinct()->pluck('brand') as $name) {
            DB::table('brands')->insert(['name' => $name, 'slug' => Str::slug($name).'-'.bin2hex(random_bytes(3))]);
        }
        Schema::table('categories', function (Blueprint $t) {
            $t->text('description')->nullable();
            $t->string('photo')->nullable();
        });
        Schema::table('products', function (Blueprint $t) {
            $t->string('model')->nullable();
            $t->string('barcode')->nullable();
            $t->string('family')->nullable()->index();
            $t->string('variant')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('meta')->nullable();
            $t->string('alt')->nullable();
            $t->string('manual')->nullable();
            $t->text('warranty')->nullable();
            $t->text('service')->nullable();
            $t->text('lead_time')->nullable();
            $t->unsignedInteger('threshold')->default(0);
            $t->unsignedInteger('minimum')->default(1);
            $t->unsignedInteger('maximum')->default(10000);
            $t->unsignedBigInteger('sale')->nullable();
            $t->date('starts')->nullable();
            $t->date('ends')->nullable();
            $t->boolean('featured')->default(false);
            $t->boolean('purchasable')->default(true);
            $t->boolean('quotable')->default(false);
            $t->text('search')->nullable();
            $t->unsignedInteger('views')->default(0);
            $t->index(['active', 'category_id']);
            $t->index('brand');
        });
        Schema::create('specs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->string('name', 80);
            $t->string('value', 150);
            $t->index(['name', 'value']);
            $t->unique(['product_id', 'name']);
        });
        Schema::create('photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->string('path');
        });
        Schema::create('prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->unsignedBigInteger('price');
            $t->unsignedBigInteger('sale')->nullable();
            $t->timestamp('created_at');
        });
    }
};

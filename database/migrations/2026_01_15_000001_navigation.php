<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $t) {
            $t->string('topic')->nullable()->index();
            $t->boolean('show_footer')->default(true);
            $t->boolean('show_menu')->default(false);
            $t->unsignedInteger('position')->default(0);
            $t->string('seo_title')->nullable();
            $t->string('meta')->nullable();
            $t->boolean('noindex')->default(false);
        });
        Schema::table('categories', function (Blueprint $t) {
            $t->boolean('show_menu')->default(true);
            $t->boolean('show_home')->default(true);
            $t->unsignedInteger('position')->default(0);
            $t->text('fields')->nullable();
        });
        Schema::table('settings', function (Blueprint $t) {
            $t->string('footer_text')->nullable();
            $t->string('support_message')->nullable();
            $t->boolean('support_mobile')->default(false);
            $t->boolean('support_desktop')->default(false);
            $t->string('maps')->nullable();
            $t->string('instagram')->nullable();
            $t->string('linkedin')->nullable();
        });
        Schema::create('accessories', function (Blueprint $t) {
            $t->foreignId('product_id')->constrained();
            $t->foreignId('accessory_id')->constrained('products');
            $t->primary(['product_id', 'accessory_id']);
        });
    }
};

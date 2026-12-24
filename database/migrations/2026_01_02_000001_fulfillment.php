<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->constrained();
            $t->text('access')->nullable();
            $t->json('details')->nullable();
            $t->string('delivery')->default('Beklemede')->index();
            $t->string('carrier')->nullable();
            $t->string('tracking')->nullable();
            $t->unsignedBigInteger('fee')->default(0);
            $t->unsignedBigInteger('discount')->default(0);
            $t->string('coupon')->nullable();
            $t->string('checkout_id')->nullable()->unique();
        });
        Schema::create('order_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('actor')->nullable()->constrained('users');
            $t->string('previous')->nullable();
            $t->string('state');
            $t->text('note')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('order_id')->nullable()->constrained();
            $t->integer('quantity');
            $t->string('reason');
            $t->timestamp('created_at');
        });
        Schema::create('favorites', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->primary(['user_id', 'product_id']);
        });
        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('type');
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('minimum');
            $t->unsignedInteger('remaining');
            $t->date('starts');
            $t->date('ends');
            $t->boolean('active')->default(true);
        });
        Schema::create('shipping', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedBigInteger('fee');
            $t->unsignedBigInteger('minimum');
            $t->boolean('active')->default(true);
        });
        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->longText('body');
            $t->boolean('published')->default(false);
            $t->timestamps();
        });
        foreach (['mesafeli-satis' => 'Mesafeli Satış Sözleşmesi', 'on-bilgilendirme' => 'Ön Bilgilendirme Formu', 'kvkk' => 'KVKK Aydınlatma Metni', 'gizlilik' => 'Gizlilik Politikası', 'cerez' => 'Çerez Politikası', 'iade' => 'İptal ve İade Koşulları', 'teslimat' => 'Teslimat Koşulları', 'garanti' => 'Garanti ve Servis', 'kullanim' => 'Kullanım Koşulları', 'hakkimizda' => 'Hakkımızda', 'sss' => 'Sıkça Sorulan Sorular'] as $slug => $title) {
            DB::table('pages')->insert(compact('slug', 'title') + ['body' => '', 'created_at' => now(), 'updated_at' => now()]);
        }
    }
};

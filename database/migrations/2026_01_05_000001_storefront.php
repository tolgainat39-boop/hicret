<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $t) {
            foreach (['logo', 'mobile_logo', 'white_logo', 'favicon', 'hours', 'slogan'] as $key) {
                $t->string($key)->nullable();
            }
            $t->boolean('mobile_nav')->default(true);
        });
        DB::table('settings')->where('id', 1)->update(['slogan' => 'Endüstrinin Gücüne Güç Katıyoruz.']);
        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->string('heading');
            $t->text('description');
            $t->string('button');
            $t->string('path');
            $t->string('second')->nullable();
            $t->string('second_path')->nullable();
            $t->string('desktop')->nullable();
            $t->string('mobile')->nullable();
            $t->date('starts')->nullable();
            $t->date('ends')->nullable();
            $t->integer('position')->default(1);
            $t->boolean('active')->default(true);
        });
        DB::table('banners')->insert(['heading' => 'Endüstriyel Güç Çözümlerinde Doğru Adres', 'description' => 'İşletmenize uygun jeneratör, hava kompresörü ve endüstriyel ekipman çözümlerini keşfedin.', 'button' => 'Jeneratörleri İncele', 'path' => '/katalog?category=jeneratorler', 'second' => 'Kompresörleri İncele', 'second_path' => '/katalog?category=hava-kompresorleri']);
        Schema::create('sections', function (Blueprint $t) {
            $t->id();
            $t->string('kind')->unique();
            $t->string('title');
            $t->integer('position');
            $t->boolean('active')->default(true);
            $t->text('content')->nullable();
        });
        $n = 0;
        foreach (['hero' => 'Ana banner', 'benefits' => 'Hizmetler', 'categories' => 'Ürün grupları', 'jeneratorler' => 'Öne çıkan jeneratörler', 'hava-kompresorleri' => 'Öne çıkan hava kompresörleri', 'sale' => 'Kampanyalı ürünler', 'new' => 'Yeni gelenler', 'best' => 'Çok satanlar', 'brands' => 'Markalar', 'quote' => 'Kurumsal teklif', 'guide' => 'Satın alma rehberleri', 'hakkimizda' => 'Hakkımızda', 'sss' => 'Sıkça sorulan sorular'] as $kind => $title) {
            DB::table('sections')->insert(compact('kind', 'title') + ['position' => ++$n]);
        }
    }
};

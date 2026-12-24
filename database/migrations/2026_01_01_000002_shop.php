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
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->foreignId('parent_id')->nullable()->constrained('categories');
        });
        foreach (['Jeneratörler' => ['Benzinli', 'Dizel', 'İnverter', 'Kabinli', 'Açık Tip', 'Portatif', 'Endüstriyel', 'Otomatik Transfer Panoları', 'Jeneratör Aksesuarları'], 'Hava Kompresörleri' => ['Vidalı', 'Pistonlu', 'Sessiz', 'Yağsız', 'Yağlı', 'Mobil', 'Hava Kurutucular', 'Hava Tankları', 'Kompresör Aksesuarları'], 'Endüstriyel Ekipmanlar' => ['Hava Filtreleri', 'Güç Sistemleri', 'Bakım Ekipmanları', 'Basınçlı Hava Ekipmanları', 'Yedek Parçalar']] as $cat => $children) {
            $id = DB::table('categories')->insertGetId(['name' => $cat, 'slug' => Str::slug($cat)]);
            foreach ($children as $k => $name) {
                if ($cat === 'Jeneratörler' && $k < 7) {
                    $name .= ' Jeneratörler';
                }
                if ($cat === 'Hava Kompresörleri' && $k < 6) {
                    $name .= ' Kompresörler';
                }
                DB::table('categories')->insert(['name' => $name, 'slug' => Str::slug($name), 'parent_id' => $id]);
            }
        }
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained();
            $t->string('name');
            $t->string('brand');
            $t->string('sku')->unique();
            $t->string('slug')->unique();
            $t->string('photo');
            $t->text('description');
            $t->unsignedInteger('stock');
            $t->unsignedBigInteger('price');
            $t->unsignedTinyInteger('vat');
            $t->boolean('active')->default(true);
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('token')->unique();
            $t->string('email');
            $t->string('customer');
            $t->string('phone');
            $t->text('address');
            $t->foreignId('bank_id')->constrained();
            $t->json('items');
            $t->unsignedBigInteger('total');
            $t->string('receipt')->nullable();
            $t->string('status')->default('Ödeme Bekleniyor')->index();
            $t->text('reason')->nullable();
            $t->timestamps();
        });
    }
};

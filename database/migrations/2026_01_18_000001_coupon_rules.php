<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $t) {
            $t->boolean('combinable')->default(false);
            $t->text('bundle')->nullable();
        });
        Schema::table('shipping', fn (Blueprint $t) => $t->text('districts')->nullable());
        Schema::create('order_coupons', function (Blueprint $t) {
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('code', 40);
            $t->primary(['code', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_coupons');
        Schema::table('shipping', fn (Blueprint $t) => $t->dropColumn('districts'));
        Schema::table('coupons', fn (Blueprint $t) => $t->dropColumn(['combinable', 'bundle']));
    }
};

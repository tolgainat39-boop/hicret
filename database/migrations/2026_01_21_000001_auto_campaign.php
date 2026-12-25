<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $t) {
            $t->boolean('automatic')->default(false);
            $t->index(['automatic', 'active', 'ends']);
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $t) {
            $t->dropIndex(['automatic', 'active', 'ends']);
            $t->dropColumn('automatic');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $t) {
            $t->string('role')->primary();
            $t->json('abilities');
        });
        foreach (['Yönetici' => ['inventory', 'tickets', 'quotes', 'shipping', 'coupons'], 'Ürün Yetkilisi' => ['inventory'], 'Müşteri Destek Yetkilisi' => ['tickets'], 'Muhasebe Yetkilisi' => ['payment'], 'Sipariş Yetkilisi' => ['shipping'], 'Pazarlama Yetkilisi' => ['coupons']] as $role => $caps) {
            DB::table('role_permissions')->insert(compact('role') + ['abilities' => json_encode($caps)]);
        }
    }
};

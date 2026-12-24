<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Access
{
    const ABILITIES = ['inventory' => 'Katalog ve aktarım', 'tickets' => 'Destek ve yorumlar', 'quotes' => 'Teklif fiyatlandırma', 'shipping' => 'Sipariş ve teslimat', 'payment' => 'Dekont ve ödeme onayı', 'coupons' => 'Kuponlar'];

    public static function allows(string $role, string $ability): bool
    {
        if ($role === 'Süper Yönetici') {
            return true;
        }
        if ($role === 'Müşteri') {
            return false;
        }
        $key = 'permissions.'.$role;
        if (! request()->attributes->has($key)) {
            request()->attributes->set($key, json_decode(DB::table('role_permissions')->where('role', $role)->value('abilities') ?? '[]', true));
        }

        return in_array($ability, request()->attributes->get($key), true);
    }
}

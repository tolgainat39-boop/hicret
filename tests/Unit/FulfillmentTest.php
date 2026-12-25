<?php

namespace Tests\Unit;

use App\Services\Fulfillment;
use PHPUnit\Framework\TestCase;

class FulfillmentTest extends TestCase
{
    public function test_only_confirmed_payments_start_preparation(): void
    {
        foreach (['Ödeme Bekleniyor', 'Ödeme Reddedildi', 'Dekont Yüklendi', 'Ödeme İnceleniyor', 'Ödeme Onaylandı'] as $state) {
            $order = (object) ['delivery' => 'Beklemede', 'status' => $state];
            $this->assertSame($state === 'Ödeme Onaylandı', in_array('Sipariş Hazırlanıyor', Fulfillment::next($order), true));
            foreach (Fulfillment::STOP as $stop) {
                $order->delivery = $stop;
                $this->assertSame([], Fulfillment::next($order));
            }
        }
    }
}

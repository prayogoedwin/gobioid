<?php

namespace Tests\Unit;

use App\Services\Mayar\MayarClient;
use PHPUnit\Framework\TestCase;

class MayarClientTest extends TestCase
{
    public function test_checkout_links_must_stay_on_mayar_hosts(): void
    {
        $client = new MayarClient;

        $this->assertTrue($client->isTrustedCheckoutUrl('https://web.mayar.id/invoice/abc'));
        $this->assertTrue($client->isTrustedCheckoutUrl('https://mayar.io/pay/1'));
        $this->assertFalse($client->isTrustedCheckoutUrl('https://evil.example/mayar.id'));
        $this->assertFalse($client->isTrustedCheckoutUrl('http://web.mayar.id/invoice/abc'));
    }
}

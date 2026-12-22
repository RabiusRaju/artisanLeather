<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class BusinessContactRenderingTest extends TestCase
{
    public function test_customer_facing_backend_views_use_the_approved_business_contact_source(): void
    {
        $resources = dirname(__DIR__, 2).'/resources/views';
        $email = file_get_contents($resources.'/emails/orders/confirmed.blade.php');
        $invoice = file_get_contents($resources.'/invoice/show.blade.php');

        $this->assertStringContainsString("Setting::get('business.whatsapp', '96877057472')", $email);
        $this->assertStringNotContainsString('96812345678', $email);
        $this->assertStringNotContainsString('96892408246', $email);

        $this->assertStringContainsString("Setting::get('business.phone', '+968 77057472')", $invoice);
        $this->assertStringNotContainsString('+968 1234 5678', $invoice);
        $this->assertStringNotContainsString('+968 92408246', $invoice);
    }
}

<?php

namespace Tests\Unit;

use App\Enums\DeliveryType;
use PHPUnit\Framework\TestCase;

class DeliveryTypeTest extends TestCase
{
    public function test_started_kilogram_is_charged_in_full(): void
    {
        $this->assertSame(2900, DeliveryType::Standard->costFor(1000));
        $this->assertSame(3300, DeliveryType::Standard->costFor(1001));
        $this->assertSame(6900, DeliveryType::Express->costFor(1));
    }
}

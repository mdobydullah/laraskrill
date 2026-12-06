<?php

namespace Obydul\LaraSkrill\Tests;

use Obydul\LaraSkrill\SkrillRequest;
use PHPUnit\Framework\TestCase;

class SkrillRequestTest extends TestCase
{
    public function test_stores_and_returns_fields(): void
    {
        $request = new SkrillRequest();
        $request->amount = '5.00';
        $request->currency = 'EUR';

        $this->assertSame('5.00', $request->amount);
        $this->assertSame(['amount' => '5.00', 'currency' => 'EUR'], $request->toArray());
    }

    public function test_missing_field_returns_null_without_warning(): void
    {
        $this->assertNull((new SkrillRequest())->missing);
    }

    public function test_empty_request_converts_to_empty_array(): void
    {
        $this->assertSame([], (new SkrillRequest())->toArray());
    }

    public function test_isset_and_unset(): void
    {
        $request = new SkrillRequest();
        $request->amount = '1';

        $this->assertTrue(isset($request->amount));
        $this->assertFalse(isset($request->currency));

        unset($request->amount);

        $this->assertFalse(isset($request->amount));
    }
}

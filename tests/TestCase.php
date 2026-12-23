<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * 1 NGN = 0.001 USD in tests, so ₦10,000 is $10.00.
     */
    public const USD_RATE = 0.001;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake([
            'api.exchangerate-api.com/*' => Http::response(['rates' => ['USD' => self::USD_RATE]]),
        ]);
    }
}

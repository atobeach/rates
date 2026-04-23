<?php

namespace AtoBeach\Rates\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use AtoBeach\Rates\RatesServiceProvider;

class TestCase extends BaseTestCase
{
    /**
     * {@inheritdoc}
     */
    protected function getPackageProviders($app): array
    {
        return [RatesServiceProvider::class];
    }
}

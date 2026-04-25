<?php

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\RatesServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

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

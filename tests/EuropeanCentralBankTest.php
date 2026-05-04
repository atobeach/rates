<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Commands\Update;
use AtoBeach\Rates\Drivers\EuropeanCentralBank;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Mockery as m;
use RuntimeException;

it('can update reference file', function (): void {
    config([
        'rates.ecb.local.url' => 'http://example.com',
    ]);

    Http::fake([
        'http://example.com' => Http::response(file_get_contents(__DIR__.'/fixtures/eurofxref-daily.xml')),
    ]);

    $this->artisan(Update::class)->assertSuccessful();

    expect(database_path('ecb/eurofxref-daily.xml'))->toBeFile();
});

it('preserves the existing reference file when update fails', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'rates-ecb-test-');

    file_put_contents($path, 'original');

    config([
        'rates.ecb.local.path' => $path,
        'rates.ecb.local.url' => 'http://example.com/fail',
    ]);

    Http::fake([
        'http://example.com/fail' => Http::response('failed', 500),
    ]);

    try {
        (new EuropeanCentralBank)->update(m::mock(Command::class));
    } catch (RuntimeException $exception) {
        expect(file_get_contents($path))->toBe('original');
        @unlink($path);

        throw $exception;
    }
})->throws(RuntimeException::class);

it('can read from the reference file for the euro base', function (): void {
    config(['rates.base' => 'EUR']);
    config(['rates.driver' => 'ecb']);
    config(['rates.ecb.local.path' => __DIR__.'/fixtures/eurofxref-daily.xml']);

    $rate = Rates::get('EUR');

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'EUR',
        'driver' => EuropeanCentralBank::class,
        'provider' => 'ecb',
        'source' => 'European Central Bank',
        'date' => '2024-01-02',
        'timestamp' => null,
        'rates' => [
            'EUR' => 1.0,
            'USD' => 1.0961,
            'GBP' => 0.8599,
            'JPY' => 155.23,
        ],
    ]);
});

it('can rebase rates for a non-euro base', function (): void {
    config(['rates.base' => 'USD']);
    config(['rates.driver' => 'ecb']);
    config(['rates.ecb.local.path' => __DIR__.'/fixtures/eurofxref-daily.xml']);

    $rate = Rates::get('USD');

    expect($rate)->toBeInstanceOf(Rate::class);
    expect($rate->base)->toEqual('USD');
    expect($rate->rates['USD'])->toEqual(1.0);
    // bcmath rebase is more precise than native float division,
    // so we compare to a known string-precision value.
    expect($rate->rates['EUR'])->toEqualWithDelta(1 / 1.0961, 0.00000000000001);
});

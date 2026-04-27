<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Drivers\Snapshot;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Mockery as m;

beforeEach(function (): void {
    $this->snapshotDir = sys_get_temp_dir().'/rates-snapshots-'.bin2hex(random_bytes(4));

    config([
        'rates.snapshot.enabled' => true,
        'rates.snapshot.path' => $this->snapshotDir,
    ]);
});

afterEach(function (): void {
    if (! is_dir($this->snapshotDir)) {
        return;
    }

    foreach (glob($this->snapshotDir.'/*.json') as $file) {
        @unlink($file);
    }

    @rmdir($this->snapshotDir);
});

it('writes a snapshot file when a rate is successfully resolved', function (): void {
    $driver = fakeRateDriver(['EUR' => 0.92, 'GBP' => 0.78]);
    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    Rates::get('USD');

    $path = $this->snapshotDir.'/USD.json';
    expect(is_file($path))->toBeTrue();

    $payload = json_decode((string) file_get_contents($path), true);
    expect($payload)->toMatchArray([
        'base' => 'USD',
        'rates' => ['EUR' => 0.92, 'GBP' => 0.78],
    ]);
    expect($payload['snapshotted_at'])->toBeInt();
});

it('serves the snapshot value from disk when used as a fallback driver', function (): void {
    if (! is_dir($this->snapshotDir)) {
        mkdir($this->snapshotDir, 0o755, recursive: true);
    }

    file_put_contents($this->snapshotDir.'/USD.json', json_encode([
        'base' => 'USD',
        'source' => 'Snapshot',
        'date' => '2024-04-20',
        'timestamp' => 1713600000,
        'rates' => ['EUR' => 0.91, 'GBP' => 0.79],
    ]));

    $primary = m::mock(Driver::class);
    $primary->shouldReceive('freshUntil')->andReturn(null);
    $primary->shouldReceive('get')->andReturn(null);

    Rates::setDriver($primary);
    Rates::setFallbacks([app(Snapshot::class)]);

    $rate = Rates::get('USD');

    expect($rate)->toBeInstanceOf(Rate::class);
    expect($rate->base)->toBe('USD');
    expect($rate->rates)->toBe(['EUR' => 0.91, 'GBP' => 0.79]);
    expect($rate->driver)->toBe(Snapshot::class);
});

it('does not snapshot a rate produced by the snapshot driver itself', function (): void {
    if (! is_dir($this->snapshotDir)) {
        mkdir($this->snapshotDir, 0o755, recursive: true);
    }

    $original = json_encode([
        'base' => 'USD',
        'source' => 'Snapshot',
        'rates' => ['EUR' => 0.5],
        'snapshotted_at' => 1,
    ]);
    file_put_contents($this->snapshotDir.'/USD.json', $original);

    $primary = m::mock(Driver::class);
    $primary->shouldReceive('freshUntil')->andReturn(null);
    $primary->shouldReceive('get')->andReturn(null);

    Rates::setDriver($primary);
    Rates::setFallbacks([app(Snapshot::class)]);

    Rates::get('USD');

    $payload = json_decode((string) file_get_contents($this->snapshotDir.'/USD.json'), true);
    expect($payload['snapshotted_at'])->toBe(1);
});

it('does not write a snapshot when the feature is disabled', function (): void {
    config(['rates.snapshot.enabled' => false]);

    $driver = fakeRateDriver();
    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    Rates::get('USD');

    expect(is_file($this->snapshotDir.'/USD.json'))->toBeFalse();
});

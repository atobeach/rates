<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Fluent;

abstract class HttpDriver extends Driver
{
    /**
     * The HTTP resolver callback.
     */
    protected static ?Closure $httpResolver = null;

    /**
     * Get the URL for the HTTP request.
     */
    abstract public function url(string $base): string;

    /**
     * Set the callback used to resolve a pending HTTP request.
     */
    final public static function resolveHttpBy(Closure $callback): void
    {
        static::$httpResolver = $callback;
    }

    /**
     * Fetch and process the rate data for the given base currency.
     *
     * Sealed: HTTP drivers compose the request URL via {@see url()} and
     * may post-process the parsed body via {@see hydrate()}.
     */
    final protected function process(string $base): ?Fluent
    {
        return rescue(function () use ($base) {
            $response = $this->http()->acceptJson()->get($this->url($base));

            throw_if($response->failed());

            return new Fluent($response->json());
        }, report: false);
    }

    /**
     * Create a new HTTP request.
     */
    protected function http(): PendingRequest
    {
        $callback = static::$httpResolver ?: fn ($http) => $http;

        return value($callback, Http::withOptions(
            config('rates.http', ['timeout' => 3, 'connect_timeout' => 3])
        ));
    }
}

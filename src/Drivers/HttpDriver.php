<?php

namespace AtoBeach\Rates\Drivers;

use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Fluent;
use AtoBeach\Rates\Request;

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
    public static function resolveHttpBy(Closure $callback): void
    {
        static::$httpResolver = $callback;
    }

    /**
     * Attempt to fetch and process the rate data from the driver.
     */
    public function process(Request $request): Fluent|false
    {
        return rescue(function () use ($request) {
            $response = $this->http()->acceptJson()->get(
                $this->url($request->getBase())
            );

            throw_if($response->failed());

            return new Fluent($response->json());
        }, false, false);
    }

    /**
     * Create a new HTTP request.
     */
    protected function http(): PendingRequest
    {
        $callback = static::$httpResolver ?: fn ($http) => $http;

        return value($callback, Http::withOptions(
            config('rates.http', [
                'timeout' => 3,
                'connect_timeout' => 3,
            ])
        ));
    }
}

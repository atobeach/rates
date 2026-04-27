<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Commands;

use AtoBeach\Rates\Facades\Rates;
use Illuminate\Console\Command;

final class Refresh extends Command
{
    /**
     * The signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rates:refresh {bases?* : One or more base currency codes to refresh. Falls back to config("rates.bases").}';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Re-fetch and cache rates for the configured bases.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $bases = $this->resolveBases();

        if ($bases === []) {
            $this->components->warn('No bases to refresh. Set "rates.bases" in config or pass bases as arguments.');

            return self::SUCCESS;
        }

        $failures = 0;

        foreach ($bases as $base) {
            $this->components->task($base, function () use ($base, &$failures): bool {
                if (Rates::refresh($base) !== null) {
                    return true;
                }

                $failures++;

                return false;
            });
        }

        $this->newLine();

        if ($failures > 0) {
            $this->components->error("{$failures} base(s) failed to refresh.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Resolve the list of bases to refresh.
     *
     * @return array<int, string>
     */
    protected function resolveBases(): array
    {
        $args = (array) $this->argument('bases');

        if ($args !== []) {
            return array_values(array_map('strtoupper', $args));
        }

        $configured = config('rates.bases');

        if (is_array($configured) && $configured !== []) {
            return array_values(array_filter($configured, 'is_string'));
        }

        $default = config('rates.base');

        return is_string($default) ? [$default] : [];
    }
}

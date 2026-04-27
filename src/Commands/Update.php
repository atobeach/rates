<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Commands;

use AtoBeach\Rates\Drivers\Updatable;
use AtoBeach\Rates\Facades\Rates;
use Illuminate\Console\Command;

final class Update extends Command
{
    /**
     * The signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rates:update';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Update the configured drivers.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        foreach (Rates::drivers() as $driver) {
            if ($driver instanceof Updatable) {
                $this->line(sprintf('Updating driver [%s]...', $driver::class));

                $driver->update($this);

                $this->line(sprintf('Successfully updated driver [%s].', $driver::class));

                $this->newLine();
            }
        }

        $this->line('All configured drivers have been updated.');

        return self::SUCCESS;
    }
}

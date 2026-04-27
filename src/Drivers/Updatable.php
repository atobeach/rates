<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use Illuminate\Console\Command;

interface Updatable
{
    /**
     * Update the driver.
     */
    public function update(Command $command): void;
}

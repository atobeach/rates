<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Contracts;

use Illuminate\Console\Command;

interface Updatable
{
    /**
     * Update the driver's locally-cached data.
     */
    public function update(Command $command): void;
}

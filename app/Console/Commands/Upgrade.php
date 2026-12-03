<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class Upgrade extends Command
{
    protected $signature = 'vanillaimage:upgrade';

    protected $description = 'Show how to update the VanillaImage container.';

    public function handle(): int
    {
        $this->error('Update VanillaImage by rebuilding or replacing its container image.');

        return self::FAILURE;
    }
}

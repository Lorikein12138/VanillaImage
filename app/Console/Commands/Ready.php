<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Ready extends Command
{
    protected $signature = 'vanillaimage:ready';

    protected $description = 'Check VanillaImage configuration and database readiness.';

    public function handle(): int
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true);
        }
        if (! is_string($key) || ! Encrypter::supported($key, config('app.cipher'))) {
            $this->error('VanillaImage requires the original valid APP_KEY.');

            return self::FAILURE;
        }
        if (! is_file(base_path('installed.lock'))) {
            if (config('app.allow_install')) {
                return self::SUCCESS;
            }
            $this->error('VanillaImage requires the existing installed.lock or explicit fresh installation.');

            return self::FAILURE;
        }
        try {
            DB::connection()->getPdo();
            if (Schema::hasColumn('personal_access_tokens', 'expires_at')) {
                return self::SUCCESS;
            }
        } catch (\Throwable) {
            $this->error('VanillaImage cannot connect to the configured database.');

            return self::FAILURE;
        }
        $this->error('VanillaImage requires its database migration. Back up the database and run php artisan migrate --force.');

        return self::FAILURE;
    }
}

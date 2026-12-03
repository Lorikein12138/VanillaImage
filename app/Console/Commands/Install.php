<?php

namespace App\Console\Commands;

use App\Services\InstallService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class Install extends Command
{
    protected $signature = 'vanillaimage:install
        {--connection=sqlite : Database driver}
        {--host=127.0.0.1 : MySQL host}
        {--port=3306 : MySQL port}
        {--database= : Database name or SQLite path}
        {--username= : MySQL user}';

    protected $description = 'Install VanillaImage in an empty database.';

    public function handle(InstallService $installer): int
    {
        if (! InstallService::allowed()) {
            $this->error('VanillaImage is already installed or fresh installation is disabled.');

            return self::FAILURE;
        }
        $email = $this->ask('Administrator email');
        $password = $this->secret('Administrator password');
        $validator = Validator::make(compact('email', 'password'), [
            'email' => 'required|email',
            'password' => 'required|string|between:6,32',
        ]);
        if ($validator->fails()) {
            $this->error('VanillaImage requires a valid email and password.');

            return self::FAILURE;
        }
        $database = array_intersect_key($this->options(), array_flip(['connection', 'host', 'port', 'database', 'username']));
        $database['password'] = $database['connection'] === 'mysql' ? $this->secret('MySQL password') : '';
        try {
            $installer->install($database, $email, $password, '127.0.0.1');
        } catch (\Throwable) {
            $this->error('VanillaImage installation failed. Check the database settings and use an empty database.');

            return self::FAILURE;
        }
        $this->info('VanillaImage installation completed.');

        return self::SUCCESS;
    }
}

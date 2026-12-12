<?php

namespace App\Services\Installation;

use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\User;
use Database\Seeders\InstallSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class DatabaseInstaller
{
    public function initialize(array $options, string $email, string $passwordHash, string $ip): void
    {
        $this->connect($options);
        $schema = $options['connection'] === 'mysql' ? $options['database'] : 'main';
        if (Schema::getTables($schema) !== [] || Schema::getViews($schema) !== []) {
            throw new RuntimeException('VanillaImage 新安装只接受空数据库');
        }
        if (Artisan::call('migrate', ['--force' => true]) !== 0) {
            throw new RuntimeException('VanillaImage 数据库初始化失败');
        }
        DB::transaction(function () use ($email, $passwordHash, $ip) {
            (new InstallSeeder())->run();
            $user = new User([
                'name' => '超级管理员',
                'email' => $email,
                'password' => $passwordHash,
                'registered_ip' => $ip,
            ]);
            $user->group_id = Group::query()->firstOrFail()->id;
            $user->is_adminer = true;
            $user->status = UserStatus::Normal;
            $user->email_verified_at = now();
            $user->saveOrFail();
        });
    }

    public function validatedOptions(array $input): array
    {
        $options = [];
        foreach (['connection' => 16, 'host' => 255, 'port' => 5, 'database' => 512, 'username' => 255, 'password' => 1024] as $name => $max) {
            $value = $input[$name] ?? '';
            if ((! is_string($value) && ! is_int($value)) || strlen((string) $value) > $max
                || preg_match('/[\x00-\x1f\x7f]/', (string) $value)) {
                throw new RuntimeException('VanillaImage 数据库参数格式不正确');
            }
            $options[$name] = (string) $value;
        }
        $driver = $options['connection'];
        if (! in_array($driver, ['mysql', 'sqlite'], true) || config("database.connections.{$driver}.url")) {
            throw new RuntimeException('请选择 MySQL 或 SQLite 并使用安装页的独立连接参数');
        }
        if ($driver === 'mysql') {
            if ($options['port'] === '') {
                $options['port'] = '3306';
            }
            $port = filter_var($options['port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
            if ($port === false || ! preg_match('/\A[\w.:\[\]-]+\z/D', $options['host'])
                || $options['database'] === '' || str_contains($options['database'], ';')
                || $options['username'] === '' || config('database.connections.mysql.unix_socket')) {
                throw new RuntimeException('VanillaImage MySQL 连接参数不完整或无效');
            }

            return $options;
        }

        $root = realpath(config('app.container') ? '/data/database' : database_path());
        $database = $options['database'] ?: $root.DIRECTORY_SEPARATOR.'database.sqlite';
        $parent = realpath(dirname($database));
        if ($root === false || $parent === false || ($parent !== $root && ! str_starts_with($parent, $root.DIRECTORY_SEPARATOR))
            || is_link($database) || ! preg_match('/\A[\w.-]+\.sqlite\z/D', basename($database))) {
            throw new RuntimeException('SQLite 文件必须位于 VanillaImage 数据库目录');
        }
        $options['database'] = $parent.DIRECTORY_SEPARATOR.basename($database);

        return $options;
    }

    private function connect(array $options): void
    {
        $driver = $options['connection'];
        if ($driver === 'sqlite' && ! is_file($options['database'])) {
            $file = @fopen($options['database'], 'x');
            if ($file === false) {
                throw new RuntimeException('无法创建 SQLite 数据库');
            }
            fclose($file);
        }
        $key = "database.connections.{$driver}";
        config([
            $key => array_replace(config($key), array_intersect_key($options, config($key)), ['url' => null]),
            'database.default' => $driver,
        ]);
        DB::purge($driver);
    }
}

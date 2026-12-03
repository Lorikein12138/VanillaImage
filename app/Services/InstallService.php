<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\User;
use Database\Seeders\InstallSeeder;
use Dotenv\Dotenv;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class InstallService
{
    public static function allowed(): bool
    {
        return ! is_file(base_path('installed.lock'))
            && (! config('app.container') || config('app.allow_install'));
    }

    public function install(array $options, string $email, string $password, string $ip): void
    {
        $directory = config('app.container') ? '/data/config' : base_path();
        $lock = @fopen($directory.'/.vanillaimage-setup', 'c');
        if ($lock === false) {
            throw new RuntimeException('无法锁定 VanillaImage 安装');
        }
        $stagedEnvironment = null;
        $stagedMarker = null;
        $databaseComplete = false;
        try {
            if (! flock($lock, LOCK_EX | LOCK_NB) || ! self::allowed()) {
                throw new RuntimeException('VanillaImage 已安装或正在安装');
            }
            $environment = $directory.'/.env';
            $marker = $directory.'/installed.lock';
            if (! is_file($environment) || is_link($environment) || ! is_writable($environment)
                || file_exists($marker) || is_link($marker)) {
                throw new RuntimeException('VanillaImage 配置文件不可写或安装标记已存在');
            }

            $options = $this->validatedOptions($options);
            $passwordHash = Hash::make($password);
            $stagedEnvironment = $this->stageFile($directory, '.setup-env-', $this->environmentContent($environment, $options));
            $stagedMarker = $this->stageFile($directory, '.setup-lock-', '');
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
            $databaseComplete = true;
            if (! @rename($stagedEnvironment, $environment) || file_exists($marker) || is_link($marker)
                || ! @rename($stagedMarker, $marker)) {
                throw new RuntimeException('VanillaImage 初始化数据库已完成，请按文档恢复安装状态');
            }
        } finally {
            if (! $databaseComplete) {
                foreach ([$stagedEnvironment, $stagedMarker] as $staged) {
                    if ($staged !== null) {
                        @unlink($staged);
                    }
                }
            }
            fclose($lock);
        }
    }

    private function validatedOptions(array $input): array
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

    private function environmentContent(string $path, array $options): string
    {
        $content = @file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('无法读取 VanillaImage 配置文件');
        }
        $original = $this->parseEnvironment($content);
        $expected = [];
        foreach ($options as $name => $value) {
            $key = 'DB_'.strtoupper($name);
            if (($override = getenv($key)) !== false && $override !== $value && $override !== ($original[$key] ?? null)) {
                throw new RuntimeException('VanillaImage 数据库参数与环境变量冲突');
            }
            // Laravel treats these unwrapped strings as typed values.
            $literal = preg_match('/\A(?:true|false|empty|null|\((?:true|false|empty|null)\))\z/i', $value)
                || preg_match('/\A([\'"])(.*)\1\z/', $value) ? '"'.$value.'"' : $value;
            $expected[$key] = $literal;
            $line = $key.'="'.addcslashes($literal, "\\\"\$").'"';
            $content = preg_replace_callback('/^[ \t]*'.$key.'[ \t]*=.*$/m', fn () => $line, $content, -1, $count);
            if ($count === 0) {
                $content .= "\n".$line."\n";
            }
        }
        $parsed = $this->parseEnvironment($content);
        foreach ($expected as $key => $value) {
            if (($parsed[$key] ?? null) !== $value) {
                throw new RuntimeException('VanillaImage 无法安全保存数据库参数');
            }
        }

        return $content;
    }

    private function parseEnvironment(string $content): array
    {
        try {
            return Dotenv::parse($content);
        } catch (\Throwable) {
            throw new RuntimeException('VanillaImage 无法解析准备保存的配置');
        }
    }

    private function stageFile(string $directory, string $prefix, string $content): string
    {
        $temporary = @tempnam($directory, $prefix);
        if ($temporary === false) {
            throw new RuntimeException('无法预备 VanillaImage 持久配置');
        }
        $ready = false;
        $file = null;
        try {
            if (realpath(dirname($temporary)) !== realpath($directory) || ! @chmod($temporary, 0600)
                || ($file = @fopen($temporary, 'wb')) === false
                || @fwrite($file, $content) !== strlen($content) || ! @fflush($file) || ! @fsync($file)) {
                throw new RuntimeException('无法预备 VanillaImage 持久配置');
            }
            $ready = true;

            return $temporary;
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
            if (! $ready) {
                @unlink($temporary);
            }
        }
    }
}


<?php

namespace App\Services;

use App\Services\Installation\DatabaseInstaller;
use App\Services\Installation\EnvironmentWriter;
use App\Services\Installation\PendingInstallation;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

final class InstallService
{
    public function __construct(
        private readonly DatabaseInstaller $database = new DatabaseInstaller(),
        private readonly EnvironmentWriter $writer = new EnvironmentWriter(),
    ) {}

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

            $options = $this->database->validatedOptions($options);
            $passwordHash = Hash::make($password);
            $pending = PendingInstallation::prepare($directory, $this->writer->render($environment, $options));
            try {
                $this->database->initialize($options, $email, $passwordHash, $ip);
            } catch (\Throwable $error) {
                $pending->discard();
                throw $error;
            }

            // Keep unpublished files for manual recovery once the database is initialized.
            $pending->publish();
        } finally {
            fclose($lock);
        }
    }
}

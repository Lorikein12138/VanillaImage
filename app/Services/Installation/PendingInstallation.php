<?php

namespace App\Services\Installation;

use RuntimeException;

final readonly class PendingInstallation
{
    private function __construct(
        private string $directory,
        private string $environment,
        private string $marker,
    ) {}

    public static function prepare(string $directory, string $content): self
    {
        $environment = self::stageFile($directory, '.setup-env-', $content);
        try {
            return new self($directory, $environment, self::stageFile($directory, '.setup-lock-', ''));
        } catch (\Throwable $error) {
            @unlink($environment);
            throw $error;
        }
    }

    public function discard(): void
    {
        @unlink($this->environment);
        @unlink($this->marker);
    }

    public function publish(): void
    {
        $marker = $this->directory.'/installed.lock';
        if (! @rename($this->environment, $this->directory.'/.env') || file_exists($marker) || is_link($marker)
            || ! @rename($this->marker, $marker)) {
            throw new RuntimeException('VanillaImage 初始化数据库已完成，请按文档恢复安装状态');
        }
    }

    private static function stageFile(string $directory, string $prefix, string $content): string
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

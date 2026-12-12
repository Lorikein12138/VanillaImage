<?php

namespace App\Services\Installation;

use Dotenv\Dotenv;
use RuntimeException;

final class EnvironmentWriter
{
    public function render(string $path, array $options): string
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
}

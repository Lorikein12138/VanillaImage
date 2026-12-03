<?php

namespace App\Services;

use App\Enums\GroupConfigKey;
use App\Enums\ConfigKey;
use App\Enums\StrategyKey;
use App\Models\Image;
use App\Models\Strategy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LocalMedia
{
    private const MIME_TYPES = [
        'jpeg' => 'image/jpeg', 'jpg' => 'image/jpeg', 'png' => 'image/png',
        'gif' => 'image/gif', 'tif' => 'image/tiff', 'tiff' => 'image/tiff',
        'bmp' => 'image/bmp', 'ico' => 'image/x-icon', 'psd' => 'image/vnd.adobe.photoshop',
        'webp' => 'image/webp', 'avif' => 'image/avif', 'heic' => 'image/heic',
    ];

    public static function root(Strategy $strategy): string
    {
        $default = config('filesystems.disks.uploads.root');
        $root = $strategy->configs->get('root') ?: $default;
        if (! config('app.container')) {
            return $root;
        }

        $resolved = realpath($root);
        $allowed = [$default, ...explode(',', (string) env('VANILLAIMAGE_LOCAL_ROOTS', ''))];
        foreach ($allowed as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '' || $candidate[0] !== '/') {
                continue;
            }
            $base = realpath($candidate);
            if ($resolved !== false && $base !== false && $base !== '/'
                && is_dir($resolved) && ($resolved === $base || str_starts_with($resolved, $base.'/'))) {
                return $resolved;
            }
        }

        throw new InvalidArgumentException('本地储存目录必须位于配置的容器媒体目录内');
    }

    private static function route(string $address): ?array
    {
        $url = parse_url($address);
        if (! isset($url['host'], $url['path'])) {
            return null;
        }
        $prefix = trim(rawurldecode($url['path']), '/');

        return $prefix === '' ? null : [strtolower($url['host']), $prefix];
    }

    public static function lockStrategies(): void
    {
        // The existing configuration row serializes writers on MySQL and starts the SQLite write transaction.
        DB::table('configs')->where('name', ConfigKey::AppName)->update(['name' => ConfigKey::AppName]);
    }

    public static function validateStrategy(Strategy $strategy): void
    {
        self::root($strategy);
        $address = $strategy->configs->get('url');
        $route = self::route($address);
        $url = parse_url($address);
        if ($route === null || ! in_array(strtolower($url['scheme'] ?? ''), ['http', 'https'], true)
            || isset($url['user']) || isset($url['query']) || isset($url['fragment'])
            || preg_match('/%(?:2f|5c)/i', $url['path'])) {
            throw new InvalidArgumentException('访问域名需要有效的 HTTP 或 HTTPS 根路径');
        }
        [$host, $prefix] = $route;
        if (! self::validPath($prefix) || str_starts_with($url['path'], '//')) {
            throw new InvalidArgumentException('根路径名称不符合规则');
        }
        foreach ([config('app.thumbnail_path'), 'fonts', 'css', 'js'] as $reserved) {
            if (self::overlaps($prefix, trim($reserved, '/'))) {
                throw new InvalidArgumentException('系统保留路径：'.$reserved);
            }
        }
        $existing = Strategy::query()->where('key', StrategyKey::Local)
            ->when($strategy->exists, fn ($query) => $query->where('id', '<>', $strategy->id))
            ->lockForUpdate()->get(['configs']);
        foreach ($existing as $other) {
            $previous = self::route((string) $other->configs->get('url'));
            if ($previous !== null && $previous[0] === $host && self::overlaps($prefix, $previous[1])) {
                throw new InvalidArgumentException('根路径已经存在');
            }
        }
    }

    private static function overlaps(string $left, string $right): bool
    {
        return $left === $right || str_starts_with($left, $right.'/') || str_starts_with($right, $left.'/');
    }

    private static function validPath(string $path): bool
    {
        if (strlen($path) > 4096 || preg_match('/[\\\\%\x00-\x1f\x7f]/u', $path) !== 0) {
            return false;
        }
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment[0] === '.') {
                return false;
            }
        }

        return true;
    }

    public function __invoke(Request $request): BinaryFileResponse
    {
        $raw = $request->getPathInfo();
        abort_unless(in_array($request->method(), ['GET', 'HEAD'], true)
            && ! preg_match('/%(?:2f|5c)/i', $raw), 404);
        $path = substr(rawurldecode($raw), 1);
        abort_unless(self::validPath($path), 404);

        $thumbnail = trim(config('app.thumbnail_path'), '/').'/';
        if (str_starts_with($path, $thumbnail)) {
            $name = substr($path, strlen($thumbnail));
            abort_unless(preg_match('/\A[0-9a-f]{32}\.png\z/D', $name), 404);

            return self::file('/data/thumbnails', $name, 'image/png');
        }

        $mime = self::MIME_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
        abort_unless($mime && is_file(base_path('installed.lock')), 404);

        $selected = [];
        $candidates = Strategy::query()->where('key', StrategyKey::Local)->get();
        foreach ($candidates as $strategy) {
            $route = self::route((string) $strategy->configs->get('url'));
            if ($route !== null && $route[0] === strtolower($request->getHost()) && str_starts_with($path, $route[1].'/')) {
                $selected[] = [$strategy, substr($path, strlen($route[1]) + 1)];
            }
        }
        abort_unless(count($selected) === 1, 404);
        [$strategy, $name] = $selected[0];
        try {
            $root = self::root($strategy);
        } catch (\InvalidArgumentException) {
            abort(404);
        }
        $directory = str_contains($name, '/') ? dirname($name) : '';
        $images = Image::query()->with(['group', 'strategy'])->where('name', basename($name))
            ->where(function ($query) use ($directory) {
                $query->where('path', $directory);
                if ($directory === '') {
                    $query->orWhereNull('path');
                }
            })
            ->whereIn('strategy_id', $candidates->modelKeys())->get()
            ->filter(fn (Image $image) => $image->pathname === $name);
        abort_unless($images->contains(fn (Image $image) => $image->strategy_id === $strategy->id), 404);
        foreach ($images as $image) {
            if ($image->group?->configs->get(GroupConfigKey::IsEnableOriginalProtection)) {
                try {
                    $sameRoot = self::root($image->strategy) === $root;
                } catch (\InvalidArgumentException) {
                    $sameRoot = false;
                }
                abort_if($sameRoot, 404);
            }
        }

        return self::file($root, $name, $mime);
    }

    private static function file(string $root, string $name, string $mime): BinaryFileResponse
    {
        $base = realpath($root);
        $path = realpath($root.'/'.$name);
        abort_unless($base !== false && $path !== false && str_starts_with($path, $base.'/')
            && is_file($path) && is_readable($path), 404);

        return response()->file($path, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

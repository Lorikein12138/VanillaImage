<?php

namespace App\Services;

use App\Enums\GroupConfigKey;
use App\Enums\StrategyKey;
use App\Models\Image;
use App\Models\Strategy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class LocalMedia
{
    private ?Collection $strategies = null;
    /** @var array<string, Collection> */
    private array $originals = [];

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

    public static function validPath(string $path): bool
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

    /** @return array{string, string, Collection<int, Image>}|null Path, MIME type and matching originals. */
    public function resolve(string $rawPath, string $host): ?array
    {
        $this->strategies = null;
        $this->originals = [];
        $path = self::decodePath($rawPath);
        if ($path === null) {
            return null;
        }

        $thumbnail = trim(config('app.thumbnail_path'), '/').'/';
        if (str_starts_with($path, $thumbnail)) {
            $name = substr($path, strlen($thumbnail));
            if (! preg_match('/\A[0-9a-f]{32}\.png\z/D', $name)) {
                return null;
            }
            $file = self::resolveFile('/data/thumbnails', $name);

            return $file === null ? null : [$file, 'image/png', new Collection()];
        }

        $original = $this->resolveOriginal($path, $host);

        return $original === null ? null : array_slice($original, 0, 3);
    }

    private static function decodePath(string $raw): ?string
    {
        if (preg_match('/%(?:2f|5c)/i', $raw)) {
            return null;
        }
        $path = substr(rawurldecode($raw), 1);

        return self::validPath($path) ? $path : null;
    }

    public function canServeOriginal(Image $image, string $url): bool
    {
        $parts = parse_url($url);
        if (! isset($parts['path'], $parts['host'])) {
            return false;
        }

        $path = self::decodePath($parts['path']);
        $original = $path === null ? null : $this->resolveOriginal($path, $parts['host']);
        if ($original === null) {
            return false;
        }
        [, , $images, $strategy] = $original;

        return $strategy->id === $image->strategy_id && $images->contains(fn (Image $record) => $record->id === $image->id);
    }

    /** Preload the exact pathname candidates for one bounded sitemap page. */
    public function prepareOriginals(iterable $images): void
    {
        $paths = [];
        foreach ($images as $image) {
            if ($image->strategy?->key === StrategyKey::Local
                && ! $image->group?->configs->get(GroupConfigKey::IsEnableOriginalProtection)
                && self::validPath($image->pathname)) {
                $paths[$image->pathname] = $image->pathname;
            }
        }

        foreach (array_chunk($paths, 100) as $chunk) {
            $records = $this->originalQuery()->where(function (Builder $query) use ($chunk) {
                foreach ($chunk as $name) {
                    $query->orWhere(fn (Builder $candidate) => self::withPathname($candidate, $name));
                }
            })->get()->groupBy('pathname');
            foreach ($chunk as $name) {
                $this->originals[$name] = $records->get($name, new Collection());
            }
        }
    }

    private function localStrategies(): Collection
    {
        return $this->strategies ??= Strategy::query()->where('key', StrategyKey::Local)->get();
    }

    private function originalQuery(): Builder
    {
        return Image::query()->with(['group', 'strategy'])->whereIn('strategy_id', $this->localStrategies()->modelKeys());
    }

    private static function withPathname(Builder $query, string $name): Builder
    {
        $directory = str_contains($name, '/') ? dirname($name) : '';

        return $query->where('name', basename($name))->inDirectory($directory);
    }

    private function originalRecords(string $name): Collection
    {
        return $this->originals[$name] ?? self::withPathname($this->originalQuery(), $name)->get()
            ->filter(fn (Image $image) => $image->pathname === $name);
    }

    /** @return array{string, string, Collection<int, Image>, Strategy}|null */
    private function resolveOriginal(string $path, string $host): ?array
    {
        $mime = self::MIME_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
        if (! $mime || ! is_file(base_path('installed.lock'))) {
            return null;
        }

        $selected = [];
        $candidates = $this->localStrategies();
        foreach ($candidates as $strategy) {
            $route = self::route((string) $strategy->configs->get('url'));
            if ($route !== null && $route[0] === strtolower($host) && str_starts_with($path, $route[1].'/')) {
                $selected[] = [$strategy, substr($path, strlen($route[1]) + 1)];
            }
        }
        if (count($selected) !== 1) {
            return null;
        }
        [$strategy, $name] = $selected[0];
        try {
            $root = self::root($strategy);
        } catch (InvalidArgumentException) {
            return null;
        }
        $images = $this->originalRecords($name);
        if (! $images->contains(fn (Image $image) => $image->strategy_id === $strategy->id)) {
            return null;
        }
        $matching = $images->filter(function (Image $image) use ($root) {
            try {
                return self::root($image->strategy) === $root;
            } catch (InvalidArgumentException) {
                return false;
            }
        });
        foreach ($matching as $image) {
            if ($image->group?->configs->get(GroupConfigKey::IsEnableOriginalProtection)) {
                return null;
            }
        }

        $file = self::resolveFile($root, $name);

        return $file === null ? null : [$file, $mime, $matching, $strategy];
    }

    private static function resolveFile(string $root, string $name): ?string
    {
        $base = realpath($root);
        $path = realpath($root.'/'.$name);

        return $base !== false && $path !== false && str_starts_with($path, $base.'/')
            && is_file($path) && is_readable($path) ? $path : null;
    }
}

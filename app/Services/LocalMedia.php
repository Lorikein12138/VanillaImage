<?php

namespace App\Services;

use App\Enums\GroupConfigKey;
use App\Enums\StrategyKey;
use App\Models\Image;
use App\Models\Strategy;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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

    public function __invoke(Request $request): BinaryFileResponse
    {
        $this->strategies = null;
        $this->originals = [];
        abort_unless(in_array($request->method(), ['GET', 'HEAD'], true), 404);
        $path = self::decodePath($request->getPathInfo());

        $thumbnail = trim(config('app.thumbnail_path'), '/').'/';
        if (str_starts_with($path, $thumbnail)) {
            $name = substr($path, strlen($thumbnail));
            abort_unless(preg_match('/\A[0-9a-f]{32}\.png\z/D', $name), 404);

            return self::file(self::resolveFile('/data/thumbnails', $name), 'image/png');
        }

        [$file, $mime, $images] = $this->resolveOriginal($path, $request->getHost());
        $seo = app(Seo::class);
        $indexable = $images->every(fn (Image $image) => $seo->canIndexImage($image, sourceVerified: true));

        return self::file($file, $mime, $indexable);
    }

    private static function decodePath(string $raw): string
    {
        abort_if(preg_match('/%(?:2f|5c)/i', $raw), 404);
        $path = substr(rawurldecode($raw), 1);
        abort_unless(self::validPath($path), 404);

        return $path;
    }

    public function canServeOriginal(Image $image, string $url): bool
    {
        $parts = parse_url($url);
        if (! isset($parts['path'], $parts['host'])) {
            return false;
        }

        try {
            $path = self::decodePath($parts['path']);
            [, , $images, $strategy] = $this->resolveOriginal($path, $parts['host']);

            return $strategy->id === $image->strategy_id && $images->contains(fn (Image $record) => $record->id === $image->id);
        } catch (NotFoundHttpException) {
            return false;
        }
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

        return $query->where('name', basename($name))->where(function ($query) use ($directory) {
            $query->where('path', $directory);
            if ($directory === '') {
                $query->orWhereNull('path');
            }
        });
    }

    private function originalRecords(string $name): Collection
    {
        return $this->originals[$name] ?? self::withPathname($this->originalQuery(), $name)->get()
            ->filter(fn (Image $image) => $image->pathname === $name);
    }

    private function resolveOriginal(string $path, string $host): array
    {
        $mime = self::MIME_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
        abort_unless($mime && is_file(base_path('installed.lock')), 404);

        $selected = [];
        $candidates = $this->localStrategies();
        foreach ($candidates as $strategy) {
            $route = self::route((string) $strategy->configs->get('url'));
            if ($route !== null && $route[0] === strtolower($host) && str_starts_with($path, $route[1].'/')) {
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
        $images = $this->originalRecords($name);
        abort_unless($images->contains(fn (Image $image) => $image->strategy_id === $strategy->id), 404);
        $matching = $images->filter(function (Image $image) use ($root) {
            try {
                return self::root($image->strategy) === $root;
            } catch (\InvalidArgumentException) {
                return false;
            }
        });
        foreach ($matching as $image) {
            if ($image->group?->configs->get(GroupConfigKey::IsEnableOriginalProtection)) {
                abort(404);
            }
        }

        return [self::resolveFile($root, $name), $mime, $matching, $strategy];
    }

    private static function resolveFile(string $root, string $name): string
    {
        $base = realpath($root);
        $path = realpath($root.'/'.$name);
        abort_unless($base !== false && $path !== false && str_starts_with($path, $base.'/')
            && is_file($path) && is_readable($path), 404);

        return $path;
    }

    private static function file(string $path, string $mime, bool $indexable = false): BinaryFileResponse
    {
        return response()->file($path, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => $indexable ? 'index' : 'noindex',
        ]);
    }
}

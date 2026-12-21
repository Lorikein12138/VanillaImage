<?php

namespace App\Services;

use App\Enums\ConfigKey;
use App\Enums\GroupConfigKey;
use App\Enums\ImagePermission;
use App\Enums\StrategyKey;
use App\Models\Config;
use App\Models\Image;
use App\Models\Strategy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

final class Seo
{
    public const SETTINGS = [ConfigKey::SeoTitle, ConfigKey::SeoCanonicalUrl, ConfigKey::SeoIndexImages];

    private bool $loaded = false;
    private ?Collection $settings = null;

    public function __construct(private readonly SiteBranding $branding, private readonly LocalMedia $localMedia) {}

    public function available(): bool
    {
        return $this->configs()?->has(ConfigKey::AppName) ?? false;
    }

    private function configs(): ?Collection
    {
        if (! $this->loaded) {
            $this->loaded = true;
            if (is_file(base_path('installed.lock'))) {
                try {
                    // Use a fresh snapshot for each SEO service, including the current indexing switches.
                    $this->settings = Config::query()->whereIn('name', [...self::SETTINGS, ConfigKey::AppName,
                        ConfigKey::SiteDescription, ConfigKey::IsEnableGallery, ConfigKey::IsAllowGuestUpload])->pluck('value', 'name');
                } catch (QueryException) {
                    return null;
                }
            }
        }

        return $this->settings;
    }

    public static function normalizeRoot(string $value): ?string
    {
        $parts = self::httpParts($value);
        if ($parts === null) {
            return null;
        }

        $path = self::basePath($parts['path'] ?? '');
        if ($path === null) {
            return null;
        }

        $root = strtolower($parts['scheme']).'://'.strtolower($parts['host'])
            .(isset($parts['port']) ? ':'.$parts['port'] : '').rtrim($path, '/').'/';

        return strlen($root) <= 1750 ? $root : null;
    }

    private static function basePath(string $path): ?string
    {
        if (preg_match('~//|%(?![0-9a-f]{2})|[<>"{}|^`\[\]]~i', $path)) {
            return null;
        }

        $segments = explode('/', trim($path, '/'));
        foreach ($segments as &$segment) {
            $segment = rawurldecode($segment);
            if (! preg_match('//u', $segment) || in_array($segment, ['.', '..'], true)
                || preg_match('~[/?#%\\\\\x00-\x1f\x7f]~', $segment)) {
                return null;
            }
            $segment = rawurlencode($segment);
        }

        return '/'.implode('/', $segments);
    }

    private static function httpParts(string $value): ?array
    {
        if ($value === '' || strlen($value) > 2048 || preg_match('/[\\\\\x00-\x20\x7f]/', $value)) {
            return null;
        }

        $parts = parse_url($value);
        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || ! isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || ! filter_var($parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : ''), FILTER_VALIDATE_URL)) {
            return null;
        }

        return $parts;
    }

    public function root(): ?string
    {
        return self::normalizeRoot((string) $this->configs()?->get(ConfigKey::SeoCanonicalUrl))
            ?? self::normalizeRoot((string) config('app.url'));
    }

    public function url(string $path = ''): ?string
    {
        $root = $this->root();

        return $root === null ? null : $root.ltrim($path, '/');
    }

    public function homeIndexable(): bool
    {
        return $this->root() !== null && (bool) $this->configs()?->get(ConfigKey::IsAllowGuestUpload);
    }

    public function imagesIndexable(): bool
    {
        $config = $this->configs();

        return $this->root() !== null && $config?->get(ConfigKey::IsEnableGallery)
            && $config->get(ConfigKey::SeoIndexImages, false);
    }

    public function publicImages(): Builder
    {
        return Image::query()->with(['group', 'strategy'])
            ->whereNotNull('user_id')->where('permission', ImagePermission::Public)
            ->where('is_unhealthy', false)->whereHas('group')
            ->whereHas('strategy', fn (Builder $query) => $query->whereIn('key', array_keys(Strategy::DRIVERS)));
    }

    public function prepareImages(iterable $images): void
    {
        if (config('app.container')) {
            $this->localMedia->prepareOriginals($images);
        }
    }

    public function canIndexImage(Image $image, bool $sourceVerified = false): bool
    {
        return $this->imagesIndexable() && $image->user_id !== null
            && $image->permission === ImagePermission::Public && ! $image->is_unhealthy
            && $image->group !== null && array_key_exists($image->strategy?->key ?? 0, Strategy::DRIVERS)
            && self::validKey($image->key) && ($sourceVerified || $this->imageUrl($image) !== null) && $this->available();
    }

    public function imageUrl(Image $image): ?string
    {
        if ($image->strategy === null || ! self::validKey($image->key)) {
            return null;
        }
        $query = (string) $image->strategy->configs->get('queries', '');
        if ($query !== '' && (! preg_match("#^\\?[a-zA-Z0-9._!$&'()*+,;=:@/?%~-]*$#D", $query)
            || preg_match('/%(?![0-9a-f]{2})/i', $query))) {
            return null;
        }

        // Original protection uses the existing public protected link, never the storage URL.
        if ($image->group?->configs->get(GroupConfigKey::IsEnableOriginalProtection)) {
            if (! in_array($image->extension, config('convention.group.accepted_file_suffixes'), true)) {
                return null;
            }
            $protected = $this->url($image->key.'.'.$image->extension);

            return $protected !== null && self::httpParts($protected.$query) !== null ? $protected.$query : null;
        }

        $isLocal = $image->strategy->key === StrategyKey::Local;
        $base = (string) $image->strategy->configs->get('url');
        if ($isLocal && str_starts_with($base, '/') && ! str_starts_with($base, '//') && $this->root() !== null) {
            $parts = parse_url($this->root());
            $base = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '').$base;
        }
        $parts = self::httpParts($base);
        if ($parts === null || isset($parts['query']) || isset($parts['fragment'])) {
            return null;
        }
        $base = self::normalizeRoot($base);
        if ($base === null || ($isLocal && ! LocalMedia::validPath($image->pathname))) {
            return null;
        }

        $segments = explode('/', $image->pathname);
        foreach ($segments as $segment) {
            if ($segment === '' || in_array($segment, ['.', '..'], true) || ! preg_match('//u', $segment)
                || preg_match('/[\\\\\x00-\x1f\x7f]/', $segment)) {
                return null;
            }
        }
        $url = $base.implode('/', array_map('rawurlencode', $segments)).$query;
        if (self::httpParts($url) === null || ($isLocal && config('app.container') && ! $this->localMedia->canServeOriginal($image, $url))) {
            return null;
        }

        return $url;
    }

    private static function validKey(string $key): bool
    {
        return preg_match('/\A[a-zA-Z0-9]+\z/D', $key) === 1;
    }

    public function photoUrl(Image $image): ?string
    {
        return $this->url('photo/'.rawurlencode($image->key));
    }

    public function name(): string
    {
        return trim((string) $this->configs()?->get(ConfigKey::AppName)) ?: (config('app.name') ?: 'VanillaImage');
    }

    public function title(): string
    {
        return trim((string) $this->configs()?->get(ConfigKey::SeoTitle)) ?: $this->name();
    }

    public function description(): string
    {
        return trim((string) $this->configs()?->get(ConfigKey::SiteDescription)) ?: '上传、托管图片并获取分享链接。';
    }

    public function cover(): ?string
    {
        foreach (['share-cover', 'logo'] as $kind) {
            $bytes = $this->branding->read($kind);
            if ($bytes !== null && $this->branding->contentType($bytes, $kind) !== null) {
                return $this->url('site-branding/'.$kind.'?v='.hash('sha256', $bytes));
            }
        }

        return null;
    }
}

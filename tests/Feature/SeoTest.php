<?php

namespace Tests\Feature;

use App\Enums\GroupConfigKey;
use App\Enums\StrategyKey;
use App\Http\Controllers\Common\LocalMediaController;
use App\Models\Config;
use App\Models\Group;
use App\Models\Image;
use App\Models\Strategy;
use App\Models\User;
use App\Services\Seo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Installation marker is created only after the in-memory database has been seeded.
        $lock = base_path('installed.lock');
        $this->assertFileDoesNotExist($lock);
        touch($lock);
        $this->beforeApplicationDestroyed(function () use ($lock) {
            if (is_file($lock)) {
                unlink($lock);
            }
        });
        config(['app.url' => 'https://images.example.test']);
        View::composer('*', function ($view) {
            $view->with('_is_notice', false);
            $view->with('_group', auth()->user()?->group ?? Group::query()->where('is_guest', true)->first());
        });
    }

    public function test_homepage_uses_configured_url_and_encoded_metadata(): void
    {
        $this->setting('seo_title', 'Photos </script><script>alert(1)</script>');
        $this->setting('site_description', 'Pictures & albums');
        $this->get('http://untrusted.example.test/?keyword=x')->assertOk()
            ->assertSee('href="https://images.example.test/"', false)
            ->assertSee('name="robots" content="index, follow"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('Pictures & albums')
            ->assertDontSee('</script><script>alert(1)</script>', false);
        $this->get('/login')->assertOk()->assertSee('name="robots" content="noindex, follow"', false);
    }

    public function test_admin_can_save_seo_settings_in_an_existing_database(): void
    {
        Config::query()->whereIn('name', ['seo_title', 'seo_canonical_url', 'seo_index_images'])->delete();
        $this->putJson('/admin/settings/seo', ['seo_title' => 'New title'])->assertUnauthorized();
        $admin = User::factory()->create();
        $this->actingAs($admin)->putJson('/admin/settings/seo', ['seo_title' => 'New title'])->assertForbidden();
        $admin->forceFill(['is_adminer' => true])->save();
        $this->get('/admin/settings')->assertOk()->assertSee('SEO');
        $this->putJson('/admin/settings/seo', [
            'seo_title' => 'New title', 'seo_canonical_url' => 'https://canonical.example.test/?q=x#hash', 'seo_index_images' => '1',
            'site_keywords' => 'photos, album', 'site_description' => 'A public photo album',
        ])->assertOk()->assertJsonPath('status', true);
        $this->assertDatabaseHas('configs', ['name' => 'seo_canonical_url', 'value' => 'https://canonical.example.test/']);
        $this->assertDatabaseHas('configs', ['name' => 'site_keywords', 'value' => 'photos, album']);
        $this->assertDatabaseHas('configs', ['name' => 'site_description', 'value' => 'A public photo album']);
        $this->putJson('/admin/settings/seo', ['seo_canonical_url' => 'javascript:alert(1)'])->assertUnprocessable();
        $this->putJson('/admin/settings/seo', ['seo_canonical_url' => 'https://user:pass@canonical.example.test/'])->assertUnprocessable();
        Cache::put('image_example', 'protected bytes', 60);
        $this->putJson('/admin/settings/save', ['seo_canonical_url' => 'https://bypass.example.test/'])->assertOk();
        $this->assertSame('protected bytes', Cache::get('image_example'));
        $this->assertDatabaseHas('configs', ['name' => 'seo_canonical_url', 'value' => 'https://canonical.example.test/']);
        $this->assertDatabaseHas('configs', ['name' => 'seo_title', 'value' => 'New title']);
        $this->putJson('/admin/settings/save', ['site_description' => 'Legacy settings request'])->assertOk();
        $this->assertDatabaseHas('configs', ['name' => 'site_description', 'value' => 'Legacy settings request']);
    }

    public function test_admin_search_matches_storage_names_and_keeps_qualifiers_for_aliases(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_adminer' => true])->save();
        $this->actingAs($admin);
        $match = $this->image($admin, 'storage-key.png');
        $match->update(['origin_name' => 'source.png', 'uploaded_ip' => '2001:db8::5']);
        $this->image($admin, 'private.png', 0)->update(['alias_name' => 'storage-key.png']);

        foreach (['is:public storage-key', 'ip:2001:db8::5 source', 'storage-key source'] as $keywords) {
            $this->get(route('admin.images', compact('keywords')))->assertOk()
                ->assertViewHas('images', fn ($images) => $images->modelKeys() === [$match->id]);
        }
    }

    public function test_sitemap_and_public_detail_respect_indexing_and_gallery_scope(): void
    {
        $user = User::factory()->create();
        $public = $this->image($user, 'public.png');
        $private = $this->image($user, 'private.png', 0);
        $unhealthy = $this->image($user, 'unhealthy.png', 1, true);
        $anonymous = $this->image($user, 'anonymous.png');
        $anonymous->user()->dissociate();
        $anonymous->save();

        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://images.example.test/sitemap.xml', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('https://images.example.test/', false)->assertDontSee($public->key);
        $this->get('/photo/'.$public->key)->assertNotFound();
        $this->setting('seo_index_images', '1');
        $this->get('/sitemap.xml')->assertOk()->assertSee('https://images.example.test/sitemap/1.xml', false);
        $this->get('/sitemap/1.xml')->assertOk()->assertSee('/photo/'.$public->key, false)
            ->assertSee('image:image', false)->assertDontSee($private->key)->assertDontSee($unhealthy->key)->assertDontSee($anonymous->key);
        $this->get('/photo/'.$public->key)->assertOk()->assertSee('ImageObject', false)->assertSee('public.png');
        foreach ([$private, $unhealthy, $anonymous] as $image) {
            $this->get('/photo/'.$image->key)->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex');
        }
        $this->setting('is_enable_gallery', '0');
        $this->get('/photo/'.$public->key)->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/sitemap/1.xml');
        $this->setting('is_allow_guest_upload', '0');
        $this->get('/')->assertRedirect('/login');
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('<loc>https://images.example.test/</loc>', false);
    }

    public function test_protected_media_preserves_bytes_and_marks_private_links_noindex(): void
    {
        $user = User::factory()->create();
        $uploads = Storage::fake('uploads');
        $strategy = Strategy::query()->firstOrFail();
        $strategy->configs = $strategy->configs->put('root', $uploads->path(''));
        Strategy::withoutEvents(fn () => $strategy->save());
        $group = $user->group;
        $group->configs = $group->configs->put(GroupConfigKey::IsEnableOriginalProtection, true);
        $group->save();
        $private = $this->image($user, 'private.png', 0);
        $bytes = 'legacy image bytes';
        $uploads->put($private->pathname, $bytes);
        $disabled = $this->get('/'.$private->key.'.png')->assertOk()->assertStreamedContent($bytes)->assertHeader('X-Robots-Tag', 'noindex');
        $this->assertStringContainsString('no-cache', $disabled->headers->get('Cache-Control'));
        $this->setting('seo_index_images', '1');
        $this->get('/'.$private->key.'.PNG')->assertOk()->assertStreamedContent($bytes)->assertHeader('X-Robots-Tag', 'noindex');
        $this->head('/'.$private->key.'.png')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        $private->permission = 1;
        $private->save();
        $indexable = $this->get('/'.$private->key.'.png')->assertOk()->assertStreamedContent($bytes)->assertHeader('X-Robots-Tag', 'index');
        $this->assertStringContainsString('no-cache', $indexable->headers->get('Cache-Control'));
        $private->permission = 0;
        $private->save();
        $this->head('/'.$private->key.'.png')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_sitemap_and_photo_urls_encode_actual_storage_names_without_referencing_private_objects(): void
    {
        $user = User::factory()->create();
        $strategy = Strategy::query()->firstOrFail();
        $strategy->key = StrategyKey::S3;
        $strategy->configs = $strategy->configs->put('url', 'https://cdn.example.test/images')->put('queries', '?a=1&b=2');
        Strategy::withoutEvents(fn () => $strategy->save());
        $private = $this->image($user, 'private.png', 0);
        $sources = [
            'private.png#foo.png' => 'private.png%23foo.png',
            'private.png?foo.png' => 'private.png%3Ffoo.png',
            'hello world.png' => 'hello%20world.png',
            '中文&100%.png' => '%E4%B8%AD%E6%96%87%26100%25.png',
        ];
        $this->setting('seo_index_images', '1');
        foreach ($sources as $name => $encoded) {
            $image = $this->image($user, $name);
            $url = 'https://cdn.example.test/images/seo/'.$encoded.'?a=1&b=2';
            $photo = $this->get('/photo/'.$image->key)->assertOk()->assertSee('src="'.htmlspecialchars($url, ENT_QUOTES).'"', false);
            $this->assertStringNotContainsString('https://cdn.example.test/images/seo/private.png?a=1', $photo->getContent());
            $this->get('/sitemap/1.xml')->assertOk()->assertSee(htmlspecialchars($url, ENT_XML1), false)->assertDontSee('/photo/'.$private->key, false);
        }
    }

    public function test_canonical_root_normalizes_valid_paths_and_rejects_malformed_paths(): void
    {
        $this->assertSame('https://[::1]:8080/%E4%B8%AD%E6%96%87/', Seo::normalizeRoot('https://[::1]:8080/中文?q=1#part'));
        $this->assertSame('https://example.test/sub%20path/', Seo::normalizeRoot('HTTPS://EXAMPLE.TEST/sub%20path'));
        foreach (['https://example.test/a%zz/', 'https://example.test/a<>', 'https://example.test/a%00',
            'https://example.test/a%2f', 'https://example.test/a%5c', 'https://example.test/%2e%2e/', 'https://example.test/%23fragment'] as $url) {
            $this->assertNull(Seo::normalizeRoot($url), $url);
        }
    }

    public function test_local_photo_requires_reachable_source_and_respects_other_protected_records(): void
    {
        $user = User::factory()->create();
        $uploads = $this->localUploads();
        $this->setting('seo_index_images', '1');
        $public = $this->image($user, 'shared.png');
        $uploads->put($public->pathname, 'stored bytes');
        $missing = $this->image($user, 'missing.png');
        $percent = $this->image($user, 'literal%.png');
        $uploads->put($percent->pathname, 'not reachable');
        $encoded = $this->image($user, 'private.png#public.png');
        $uploads->put($encoded->pathname, 'encoded bytes');
        $this->get('/photo/'.$encoded->key)->assertOk()->assertSee('https://images.example.test/i/seo/private.png%23public.png', false);
        $response = $this->get('https://images.example.test/i/seo/private.png%23public.png')->assertOk();
        $this->assertSame('encoded bytes', $response->getFile()->getContent());

        $other = $this->image($user, 'shared.png', 0);
        $duplicateStrategy = new Strategy(['key' => StrategyKey::Local, 'name' => 'Shared root',
            'configs' => $other->strategy->configs->put('url', 'https://images.example.test/another')]);
        Strategy::withoutEvents(fn () => $duplicateStrategy->save());
        $other->strategy()->associate($duplicateStrategy);
        $protectedGroup = Group::query()->create(['name' => 'Protected', 'configs' => array_replace(config('convention.group'), [GroupConfigKey::IsEnableOriginalProtection => true])]);
        $other->group()->associate($protectedGroup);
        $other->save();
        $this->get('https://images.example.test/i/seo/shared.png')->assertNotFound();
        $this->get('/photo/'.$public->key)->assertNotFound();
        $this->get('/photo/'.$missing->key)->assertNotFound();
        $this->get('/photo/'.$percent->key)->assertNotFound();
        $this->get('/sitemap/1.xml')->assertOk()->assertSee('/photo/'.$encoded->key, false)
            ->assertDontSee('/photo/'.$public->key, false)->assertDontSee('/photo/'.$missing->key, false)->assertDontSee('/photo/'.$percent->key, false);
    }

    public function test_deleting_one_strategy_record_preserves_the_shared_original(): void
    {
        $user = User::factory()->create();
        $uploads = $this->localUploads();
        $first = $this->image($user, 'shared.png');
        $uploads->put($first->pathname, 'shared bytes');
        $other = new Strategy([
            'key' => StrategyKey::Local, 'name' => 'Another URL',
            'configs' => $first->strategy->configs->put('url', 'https://images.example.test/other'),
        ]);
        Strategy::withoutEvents(fn () => $other->save());
        $nested = new Strategy([
            'key' => StrategyKey::Local, 'name' => 'Subdirectory',
            'configs' => ['root' => $uploads->path('seo'), 'url' => 'https://images.example.test/nested'],
        ]);
        Strategy::withoutEvents(fn () => $nested->save());
        $third = $first->replicate();
        $third->path = '';
        $third->strategy()->associate($nested);
        $third->save();
        $second = $first->replicate();
        $second->strategy()->associate($other);
        $second->save();

        $first->delete();
        $this->assertSame('shared bytes', $second->filesystem()->read($second->pathname));
        $second->delete();
        $this->assertSame('shared bytes', $third->filesystem()->read($third->pathname));
        $third->delete();
        $uploads->assertMissing($first->pathname);
    }

    public function test_local_sitemap_checks_shared_paths_in_bounded_batches(): void
    {
        $user = User::factory()->create();
        $uploads = $this->localUploads();
        for ($i = 0; $i < 32; $i++) {
            $image = $this->image($user, "local-{$i}.png");
            $uploads->put($image->pathname, "bytes-{$i}");
        }
        $this->setting('seo_index_images', '1');
        DB::enableQueryLog();
        try {
            $response = $this->get('/sitemap/1.xml')->assertOk();
            $xml = simplexml_load_string($response->getContent());
            $this->assertCount(33, $xml->url);
            $this->assertLessThan(30, count(DB::getQueryLog()));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    public function test_indexing_reads_current_database_settings_even_if_general_config_cache_is_stale(): void
    {
        $user = User::factory()->create();
        $public = $this->image($user, 'public.png');
        $this->setting('seo_index_images', '1');
        $this->get('/photo/'.$public->key)->assertOk();
        $cached = \App\Utils::config();
        Config::query()->where('name', 'seo_index_images')->update(['value' => '0']);
        Cache::forever('configs', $cached);
        $this->get('/photo/'.$public->key)->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/sitemap/1.xml', false);
    }

    public function test_legacy_key_outside_public_route_is_not_listed_in_sitemap(): void
    {
        $image = $this->image(User::factory()->create(), 'legacy.png');
        $image->key = 'legacy-key';
        $image->save();
        $this->setting('seo_index_images', '1');
        $this->get('/photo/legacy-key')->assertNotFound();
        $this->get('/sitemap/1.xml')->assertOk()->assertDontSee('/photo/legacy-key', false);
    }

    public function test_local_originals_preserve_existing_access_and_use_conservative_indexing_for_shared_files(): void
    {
        $user = User::factory()->create();
        $uploads = $this->localUploads();
        $public = $this->image($user, 'shared.png');
        $uploads->put($public->pathname, 'stored bytes');
        $url = 'https://images.example.test/i/seo/shared.png';
        $before = $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex')
            ->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame('stored bytes', $before->getFile()->getContent());
        $this->setting('seo_index_images', '1');
        $this->head($url)->assertOk()->assertHeader('X-Robots-Tag', 'index');
        $this->image($user, 'shared.png', 0);
        $shared = $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        $this->assertSame('stored bytes', $shared->getFile()->getContent());
        $this->get('https://images.example.test/i/seo%2Fshared.png')->assertNotFound();
        $this->get('https://other.example.test/i/seo/shared.png')->assertNotFound();
    }

    public function test_sitemap_pages_are_bounded_and_xml_escapes_public_image_urls(): void
    {
        $user = User::factory()->create();
        $strategy = Strategy::query()->firstOrFail();
        $strategy->configs = $strategy->configs->put('url', 'https://cdn.example.test/images')->put('queries', '?a=1&b=2');
        Strategy::withoutEvents(fn () => $strategy->save());
        $image = $this->image($user, 'page.png');
        $row = $image->getAttributes();
        unset($row['id']);
        for ($chunk = 0; $chunk < 10; $chunk++) {
            $rows = [];
            for ($i = 1; $i <= 100; $i++) {
                $rows[] = array_replace($row, ['key' => 'page'.($chunk * 100 + $i)]);
            }
            DB::table('images')->insert($rows);
        }
        $this->setting('seo_index_images', '1');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/sitemap/2.xml', false);
        $first = $this->get('/sitemap/1.xml')->assertOk()->assertSee('https://cdn.example.test/images/seo/page.png?a=1&amp;b=2', false)->assertDontSee('/photo/page1000', false);
        $xml = simplexml_load_string($first->getContent());
        $this->assertCount(1001, $xml->url); // 1 homepage + 1000 image records.
        $this->get('/sitemap/2.xml')->assertOk()->assertSee('/photo/page1000', false);
        $this->get('/sitemap/3.xml')->assertNotFound();
    }

    public function test_robots_and_sitemap_have_safe_installation_fallbacks(): void
    {
        unlink(base_path('installed.lock'));
        $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap:', false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('<loc>', false);
        $this->get('/photo/unknown')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_crawl_endpoints_do_not_publish_stale_cached_settings_when_database_is_missing(): void
    {
        $this->setting('seo_index_images', '1');
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:', false);
        Schema::drop('configs');
        $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap:', false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('<loc>', false);
    }

    public function test_share_cover_has_an_independent_lifecycle(): void
    {
        $original = storage_path();
        $this->app->useStoragePath(Storage::fake('seo-branding')->path(''));
        $this->beforeApplicationDestroyed(fn () => $this->app->useStoragePath($original));
        $admin = User::factory()->create();
        $admin->forceFill(['is_adminer' => true])->save();
        $image = new \Imagick();
        $image->newImage(32, 32, 'blue', 'png');
        $this->actingAs($admin)->post('/admin/settings/branding/share-cover', ['image' => UploadedFile::fake()->createWithContent('cover.png', $image->getImageBlob())])
            ->assertRedirect('/admin/settings#site-seo')->assertSessionHasNoErrors();
        $this->get('/site-branding/share-cover')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/')->assertOk()->assertSee('https://images.example.test/site-branding/share-cover?v=', false);
        $this->delete('/admin/settings/branding/share-cover')->assertRedirect('/admin/settings#site-seo');
        $this->get('/site-branding/share-cover')->assertNotFound();
    }

    private function localUploads(): FilesystemAdapter
    {
        $uploads = Storage::fake('seo-uploads');
        config(['app.container' => true, 'filesystems.disks.uploads.root' => $uploads->path('')]);
        // The container-only fallback is normally registered before the test overrides config.
        Route::fallback(LocalMediaController::class)->middleware('web');
        $strategy = Strategy::query()->firstOrFail();
        $strategy->configs = $strategy->configs->put('root', $uploads->path(''))->put('url', 'https://images.example.test/i');
        Strategy::withoutEvents(fn () => $strategy->save());

        return $uploads;
    }

    private function setting(string $name, string $value): void
    {
        Config::query()->updateOrInsert(['name' => $name], ['value' => $value]);
        Cache::forget('configs');
    }

    private function image(User $user, string $name, int $permission = 1, bool $unhealthy = false): Image
    {
        $image = new Image([
            'path' => 'seo', 'name' => $name, 'origin_name' => $name,
            'extension' => 'png', 'mimetype' => 'image/png', 'md5' => md5($name), 'sha1' => sha1($name),
            'permission' => $permission, 'is_unhealthy' => $unhealthy, 'width' => 32, 'height' => 32,
        ]);
        $image->user()->associate($user);
        $image->group()->associate($user->group);
        $image->strategy()->associate(Strategy::query()->firstOrFail());
        $image->save();

        return $image;
    }
}

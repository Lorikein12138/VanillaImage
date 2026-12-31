<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Imagick;
use Tests\TestCase;

class SiteBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $original = storage_path();
        $root = Storage::fake('branding-test')->path('');
        mkdir($root.'/framework', 0755, true);
        $this->app->useStoragePath($root);
        View::composer('*', function ($view) {
            $view->with('_is_notice', false);
            $view->with('_group', auth()->user()?->group ?? Group::query()->where('is_guest', true)->first());
        });
        $this->beforeApplicationDestroyed(fn () => $this->app->useStoragePath($original));
    }

    public function test_admin_can_replace_and_reset_each_brand_image_independently(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_adminer' => true])->save();
        $this->actingAs($admin)->get(route('admin.settings'))->assertOk()
            ->assertSee('网站标识')->assertSee(asset('favicon.ico'));

        $this->upload('logo', 'blue');
        $this->upload('favicon', 'red', 'ico');
        $icon = $this->get(route('site-branding.show', 'favicon'))->assertOk()->assertHeader('Content-Type', 'image/x-icon');
        $logo = $this->get(route('site-branding.show', 'logo'))->assertOk()
            ->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $oldHash = hash('sha256', $logo->getContent());
        $logo->assertHeader('ETag', '"'.$oldHash.'"');
        $this->assertTrue($logo->headers->hasCacheControlDirective('private'));
        $this->assertTrue($logo->headers->hasCacheControlDirective('no-cache'));
        $this->get(route('site-branding.show', 'logo'), ['If-None-Match' => $logo->headers->get('ETag')])
            ->assertStatus(304);
        $this->get(route('admin.settings'))->assertOk()->assertSee($oldHash)
            ->assertSee(hash('sha256', $icon->getContent()));

        $this->upload('logo', 'green');
        $this->get(route('site-branding.show', 'logo'), ['If-None-Match' => $logo->headers->get('ETag')])
            ->assertOk();
        $this->get(route('admin.settings'))->assertOk()->assertDontSee($oldHash);
        $this->delete(route('admin.settings.branding.reset', 'logo'))->assertRedirect(route('admin.settings').'#site-branding');
        $this->get(route('site-branding.show', 'logo'))->assertNotFound();
        $this->get(route('admin.settings'))->assertSee(asset('favicon.ico'));
        $this->assertSame($icon->getContent(), $this->get(route('site-branding.show', 'favicon'))->getContent());

        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSee(hash('sha256', $icon->getContent()));
        $this->get(route('site-branding.show', 'favicon'))->assertOk();
    }

    public function test_branding_writes_require_admin_and_reject_non_image_content(): void
    {
        $file = UploadedFile::fake()->createWithContent('logo.png', '<svg onload="alert(1)"></svg>');
        $this->post(route('admin.settings.branding.save', 'logo'), ['image' => $file])->assertRedirect(route('login'));
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $this->post(route('admin.settings.branding.save', 'logo'), ['image' => $file])->assertForbidden();
        $this->delete(route('admin.settings.branding.reset', 'logo'))->assertForbidden();

        $admin->forceFill(['is_adminer' => true])->save();
        $this->upload('logo', 'blue');
        $url = route('site-branding.show', 'logo');
        $before = $this->get($url)->assertOk()->getContent();
        $this->post(route('admin.settings.branding.save', 'logo'), ['image' => $file])->assertSessionHasErrorsIn('logo', ['image']);
        $this->assertSame($before, $this->get($url)->assertOk()->getContent());
    }

    public function test_short_write_preserves_current_logo_and_cleans_the_temporary_file(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_adminer' => true])->save();
        $this->actingAs($admin);
        $this->upload('logo', 'red');
        $url = route('site-branding.show', 'logo');
        $before = $this->get($url)->assertOk()->getContent();

        $this->app->instance(Filesystem::class, new class extends Filesystem {
            public function put($path, $contents, $lock = false)
            {
                return parent::put($path, substr($contents, 0, 1), $lock);
            }
        });
        $file = UploadedFile::fake()->createWithContent('image.png', $before);
        $this->post(route('admin.settings.branding.save', 'logo'), ['image' => $file])
            ->assertSessionHasErrorsIn('logo', ['image']);
        $this->assertSame($before, $this->get($url)->assertOk()->getContent());
        $this->assertSame(['.', '..', 'logo'], scandir(storage_path('app/site-branding')));
    }

    private function upload(string $kind, string $color, string $format = 'png'): void
    {
        $image = new Imagick();
        $image->newImage(32, 32, $color, $format);
        $file = UploadedFile::fake()->createWithContent('image.'.$format, $image->getImageBlob());
        $this->post(route('admin.settings.branding.save', $kind), ['image' => $file])
            ->assertRedirect(route('admin.settings').'#site-branding')
            ->assertSessionHasNoErrors();
    }
}

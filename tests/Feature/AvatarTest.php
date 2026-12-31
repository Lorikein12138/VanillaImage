<?php

namespace Tests\Feature;

use App\Models\User;
use App\Utils;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Imagick;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $original = storage_path();
        $this->app->useStoragePath(Storage::fake('avatars-test')->path(''));
        $this->beforeApplicationDestroyed(fn () => $this->app->useStoragePath($original));
    }

    public function test_avatar_can_be_replaced_and_reset_without_changing_other_account_settings(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $default = Utils::getAvatar($user->email);
        $before = $user->fresh()->getAttributes();
        $this->assertSame($default, $user->avatar);
        $this->actingAs($user)->post('/settings/avatar', [
            'avatar' => $this->image('red', 'jpeg'), 'user_id' => $other->id,
        ])->assertOk()->assertJsonPath('status', true);
        $url = $user->fresh()->avatar;
        $this->assertNotSame($default, $url);
        $this->assertSame($url, $user->fresh()->toArray()['avatar']);
        $this->assertSame(Utils::getAvatar($other->email), $other->fresh()->avatar);
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('ETag', '"'.hash('sha256', $response->getContent()).'"');
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-cache'));
        $image = new Imagick();
        $image->readImageBlob($response->getContent());
        $this->assertSame(256, $image->getImageWidth());
        $this->assertSame(256, $image->getImageHeight());
        $this->assertStringNotContainsString('private metadata', $response->getContent());
        $this->get($url, ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);

        $this->post('/settings/avatar', ['avatar' => $this->image('blue', 'webp')])
            ->assertOk()->assertJsonPath('status', true);
        $changed = $user->fresh()->avatar;
        $this->assertNotSame($url, $changed);
        $this->get($url, ['If-None-Match' => $response->headers->get('ETag')])->assertNotFound();
        $this->assertNotSame($response->getContent(), $this->get($changed)->assertOk()->getContent());
        $this->actingAs($other)->delete('/settings/avatar', ['user_id' => $user->id])->assertOk();
        $this->assertSame($changed, $user->fresh()->avatar);
        $this->actingAs($user)->delete('/settings/avatar')->assertOk()->assertJsonPath('status', true);
        $this->assertSame($default, $user->fresh()->avatar);
        $this->get($changed)->assertNotFound();
        $this->assertEquals($before, $user->fresh()->getAttributes());
    }

    public function test_invalid_avatar_does_not_replace_the_current_image(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/settings/avatar', ['avatar' => $this->image('red')])->assertOk();
        $url = $user->fresh()->avatar;
        foreach ([
            UploadedFile::fake()->createWithContent('photo.png', '<svg/>'),
            UploadedFile::fake()->createWithContent('photo.png', str_repeat('x', 2097153)),
            $this->image('green', 'gif'),
            $this->image('red', 'png', 5000),
        ] as $invalid) {
            $this->post('/settings/avatar', ['avatar' => $invalid], ['Accept' => 'application/json'])
                ->assertUnprocessable()->assertJsonValidationErrors('avatar');
            $this->assertSame($url, $user->fresh()->avatar);
        }
    }

    public function test_upload_finishing_after_account_deletion_cannot_leave_an_avatar(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user->fresh());
        $user->delete();

        $this->post('/settings/avatar', ['avatar' => $this->image('red')])->assertUnauthorized();
        $this->assertSame(Utils::getAvatar($user->email), $user->avatar);
    }

    public function test_writes_require_login(): void
    {
        $this->post('/settings/avatar', ['avatar' => $this->image('red')])->assertRedirect(route('login'));
        $this->delete('/settings/avatar')->assertRedirect(route('login'));
    }

    private function image(string $color, string $format = 'png', int $width = 512): UploadedFile
    {
        $image = new Imagick();
        $image->newImage($width, 300, $color, $format);
        $image->setImageProperty('comment', 'private metadata');

        return UploadedFile::fake()->createWithContent('portrait.'.$format, $image->getImageBlob());
    }
}

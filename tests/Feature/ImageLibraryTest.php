<?php

namespace Tests\Feature;

use App\Enums\ConfigKey;
use App\Enums\GroupConfigKey;
use App\Enums\ImagePermission;
use App\Enums\UserConfigKey;
use App\Enums\Watermark\Mode;
use App\Models\Config;
use App\Models\Image;
use App\Models\Strategy;
use App\Models\User;
use App\Services\ImageProcessing;
use App\Services\Media\ProtectedImage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Imagick;
use RuntimeException;
use Tests\TestCase;

class ImageLibraryTest extends TestCase
{
    use RefreshDatabase;

    private FilesystemAdapter $uploads;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploads = Storage::fake('uploads');
        config(['app.container' => false, 'filesystems.disks.uploads.root' => $this->uploads->path('')]);
        $this->app->usePublicPath(Storage::fake('image-library-public')->path(''));
        $user = User::factory()->create();
        $group = $user->group;
        $strategy = $group->strategies()->firstOrFail();
        $strategy->configs = $strategy->configs->put('root', $this->uploads->path(''));
        Strategy::withoutEvents(fn () => $strategy->save());
        $configs = $group->configs;
        $configs[GroupConfigKey::PathNamingRule] = 'library';
        // Model the same resolved filename for every upload without depending on wall-clock timing.
        $configs[GroupConfigKey::FileNamingRule] = '1736942400';
        $group->configs = $configs;
        $group->save();
        $this->actingAs($user->refresh());
    }

    public function test_library_preserves_upload_order_when_timestamps_tie(): void
    {
        $this->freezeSecond();
        $first = $this->upload($this->png('red'));
        $second = $this->upload($this->png('blue'));

        $this->getJson(route('user.images', ['order' => 'newest']))->assertOk()
            ->assertJsonPath('data.images.data.0.id', $second->id)
            ->assertJsonPath('data.images.data.1.id', $first->id);
        $this->getJson(route('user.images', ['order' => 'earliest']))->assertOk()
            ->assertJsonPath('data.images.data.0.id', $first->id)
            ->assertJsonPath('data.images.data.1.id', $second->id);
    }

    public function test_invalid_movement_ids_cannot_detach_an_image(): void
    {
        $album = Auth::user()->albums()->create(['name' => 'Source']);
        $image = $this->upload($this->png('red'), ['album_id' => $album->id]);
        foreach ([[[$image->id], 'invalid'], [[$image->id.'x'], null], [[[$image->id]], 0]] as [$selected, $id]) {
            $this->putJson(route('user.images.movement'), compact('selected', 'id'))
                ->assertOk()->assertJsonPath('status', false);
            $this->assertSame($album->id, $image->refresh()->album_id);
        }
    }

    public function test_failed_rejection_counter_preserves_the_original(): void
    {
        $image = $this->upload($this->png('red'));
        $user = Auth::user();
        User::updating(static function () {
            throw new RuntimeException('Counter failed');
        });
        try {
            app(\App\Services\Upload\UploadWriter::class)->reject($image, $user);
            $this->fail('Expected a counter failure');
        } catch (RuntimeException $error) {
            $this->assertSame('Counter failed', $error->getMessage());
        }
        $this->assertModelExists($image);
        $this->uploads->assertExists($image->pathname);
    }

    public function test_moving_from_all_images_recounts_every_source_album(): void
    {
        $user = Auth::user();
        $first = $user->albums()->create(['name' => 'First']);
        $second = $user->albums()->create(['name' => 'Second']);
        $target = $user->albums()->create(['name' => 'Destination']);
        $a = $this->upload($this->png('red'), ['album_id' => $first->id]);
        $b = $this->upload($this->png('blue'), ['album_id' => $second->id]);

        $this->putJson(route('user.images.movement'), [
            'selected' => [$a->id, $b->id], 'id' => $target->id, 'album_id' => null,
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertSame(2, $target->refresh()->image_num);
        $this->assertSame(0, $first->refresh()->image_num);
        $this->assertSame(0, $second->refresh()->image_num);

        $other = User::factory()->create()->albums()->create(['name' => 'Other']);
        $this->putJson(route('user.images.movement'), [
            'selected' => [$a->id], 'id' => $other->id,
        ])->assertOk()->assertJsonPath('status', false);
        $this->assertSame($target->id, $a->refresh()->album_id);
        $this->assertSame(2, $target->refresh()->image_num);
    }

    public function test_protected_link_checks_access_before_returning_cached_image_bytes(): void
    {
        $image = $this->upload($this->png('red'));
        $group = $image->group;
        $group->configs = $group->configs
            ->put(GroupConfigKey::IsEnableOriginalProtection, true)
            ->put(GroupConfigKey::IsEnableWatermark, false)
            ->put(GroupConfigKey::ImageCacheTtl, 60);
        $group->save();

        $bytes = $this->uploads->get($image->pathname);
        $this->get("/{$image->key}.PNG")->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertStreamedContent($bytes);
        $this->assertSame($bytes, Cache::get("image_{$image->key}"));
        $this->get("/{$image->key}.jpg")->assertNotFound();

        $group->configs = $group->configs->put(GroupConfigKey::IsEnableOriginalProtection, false);
        $group->save();
        $this->get("/{$image->key}.png")->assertNotFound();
    }

    public function test_dynamic_watermark_uses_the_group_encoding_quality(): void
    {
        $image = $this->upload($this->png('red'));
        $original = storage_path();
        $disk = Storage::fake('watermarks');
        $this->app->useStoragePath($disk->path(''));
        $disk->put('app/public/mark.png', $this->png('blue'));
        try {
            $group = $image->group;
            $group->configs = $group->configs
                ->put(GroupConfigKey::IsEnableWatermark, true)
                ->put(GroupConfigKey::WatermarkConfigs, [
                    'mode' => Mode::Dynamic, 'driver' => 'image',
                    'drivers' => ['image' => ['image' => 'mark.png', 'position' => 'center', 'x' => 0, 'y' => 0]],
                ])
                ->put(GroupConfigKey::ImageCacheTtl, 0);
            $image->extension = 'jpg';
            foreach ([31, 88] as $quality) {
                $group->configs = $group->configs->put(GroupConfigKey::ImageSaveQuality, $quality);
                [$bytes] = app(ProtectedImage::class)->read($image);
                $this->assertSame($quality, ImageProcessing::read($bytes)->getImageCompressionQuality());
            }
        } finally {
            $this->app->useStoragePath($original);
        }
    }

    public function test_rename_adds_and_changes_the_display_suffix_without_changing_the_original(): void
    {
        $image = $this->upload($this->png('red'));
        $bytes = $this->uploads->get($image->pathname);
        $url = $image->url;

        foreach (['0', '封面', '封面.png', '画册 封面 (2)..png', '封面-v2.jpg'] as $name) {
            $this->putJson(route('user.images.rename'), ['id' => $image->id, 'name' => $name])
                ->assertOk()->assertJsonPath('status', true)->assertJsonPath('data.filename', $name);
        }

        $this->getJson(route('user.image', $image->id))->assertOk()
            ->assertJsonPath('data.image.filename', '封面-v2.jpg')
            ->assertJsonPath('data.image.url', $url)
            ->assertJsonPath('data.image.mimetype', 'image/png');
        $this->assertSame('library/1736942400.png', $image->fresh()->pathname);
        $this->assertSame('png', $image->fresh()->extension);
        $this->assertSame($bytes, $this->uploads->get($image->pathname));
    }

    public function test_rename_rejects_path_separators_and_unowned_or_missing_images(): void
    {
        $image = $this->upload($this->png('red'));
        foreach (['folder/cover.png', 'folder\\cover.png', '..', "name\ncover.png", str_repeat('a', 51)] as $name) {
            $this->putJson(route('user.images.rename'), ['id' => $image->id, 'name' => $name])
                ->assertOk()->assertJsonPath('status', false);
        }
        $this->putJson(route('user.images.rename'), ['id' => $image->id.'e0', 'name' => 'Cover'])
            ->assertOk()->assertJsonPath('status', false);

        $this->actingAs(User::factory()->create());
        foreach ([$image->id, $image->id + 1000] as $id) {
            $this->putJson(route('user.images.rename'), ['id' => $id, 'name' => 'Cover'])
                ->assertOk()->assertJsonPath('status', false);
        }
        $this->assertSame('sample.png', $image->fresh()->filename);
    }

    public function test_same_name_uploads_preserve_both_images_and_identical_content_reuses_the_file(): void
    {
        $red = $this->png('red');
        $blue = $this->png('blue');
        $first = $this->upload($red);
        $second = $this->upload($blue);
        $duplicate = $this->upload($red);

        $this->assertSame('library/1736942400.png', $first->pathname);
        $this->assertNotSame($first->pathname, $second->pathname);
        $this->assertMatchesRegularExpression('#^library/1736942400-.+\.png$#', $second->pathname);
        $this->assertSame($first->pathname, $duplicate->pathname);
        $this->assertSame($red, $this->uploads->get($first->pathname));
        $this->assertSame($blue, $this->uploads->get($second->pathname));
        $this->assertCount(2, $this->uploads->allFiles());
    }

    public function test_timestamp_uploads_advance_by_one_microsecond_until_a_name_is_free(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2025-01-15 12:00:00.123456', 'UTC'));
        $group = Auth::user()->group;
        $group->configs = $group->configs
            ->put(GroupConfigKey::PathNamingRule, 'library/{timestamp}')
            ->put(GroupConfigKey::FileNamingRule, 'photo-{timestamp}');
        $group->save();

        $red = $this->png('red');
        $blue = $this->png('blue');
        $first = $this->upload($red);
        $this->assertSame('library/1736942400/photo-1736942400123456.png', $first->pathname);

        $occupiedPath = 'library/1736942400/photo-1736942400123457.png';
        $this->uploads->put($occupiedPath, 'existing storage object');

        $second = $this->upload($blue);
        $duplicate = $this->upload($red);
        $this->assertSame('library/1736942400/photo-1736942400123458.png', $second->pathname);
        $this->assertSame($first->pathname, $duplicate->pathname);
        $this->assertSame($red, $this->uploads->get($first->pathname));
        $this->assertSame($blue, $this->uploads->get($second->pathname));
        $this->assertSame('existing storage object', $this->uploads->get($occupiedPath));
    }


    public function test_upload_preserves_an_existing_file_without_an_image_record(): void
    {
        $occupiedPath = 'library/1736942400.png';
        $red = $this->png('red');
        $blue = $this->png('blue');
        $this->uploads->put($occupiedPath, $red);

        $image = $this->upload($blue);

        $this->assertNotSame($occupiedPath, $image->pathname);
        $this->assertSame($red, $this->uploads->get($occupiedPath));
        $this->assertSame($blue, $this->uploads->get($image->pathname));
    }

    public function test_upload_reuses_the_new_copy_after_a_legacy_path_collision(): void
    {
        $red = $this->png('red');
        $blue = $this->png('blue');
        $old = $this->upload($red);
        $overwritten = $old->replicate();
        $overwritten->fill(['md5' => md5($blue), 'sha1' => sha1($blue)])->save();
        $this->uploads->put($old->pathname, $blue);

        $recovered = $this->upload($red);
        $duplicate = $this->upload($red);

        $this->assertNotSame($old->pathname, $recovered->pathname);
        $this->assertSame($recovered->pathname, $duplicate->pathname);
        $this->assertSame($red, $this->uploads->get($recovered->pathname));
        $this->assertSame($blue, $this->uploads->get($old->pathname));
        $this->assertSame($old->pathname, $overwritten->fresh()->pathname);
    }

    public function test_deleting_a_legacy_collision_preserves_each_shared_resource(): void
    {
        $red = $this->png('red');
        $blue = $this->png('blue');
        $old = $this->upload($red);
        $current = $old->replicate();
        $current->fill(['md5' => md5($blue), 'sha1' => sha1($blue)])->save();
        $this->uploads->put($old->pathname, $blue);
        $recovered = $this->upload($red);
        Cache::put("image_{$old->key}", $red, 60);

        $old->delete();

        $this->assertNull(Cache::get("image_{$old->key}"));
        $this->assertSame($blue, $this->uploads->get($current->pathname));
        $this->assertFileExists($recovered->thumbnailStoragePath());
        $recovered->delete();
        $this->uploads->assertMissing($recovered->pathname);
        $this->assertFileDoesNotExist($recovered->thumbnailStoragePath());
        $this->uploads->assertExists($current->pathname);
    }

    public function test_rolled_back_deletion_keeps_the_original_and_thumbnail(): void
    {
        $image = $this->upload($this->png('red'));
        $connection = $image->getConnection();
        $connection->beginTransaction();
        try {
            $image->delete();
        } finally {
            $connection->rollBack();
        }

        $this->assertModelExists($image);
        $this->uploads->assertExists($image->pathname);
        $this->assertFileExists($image->thumbnailStoragePath());
    }

    public function test_failed_upload_keeps_existing_bytes_and_creates_no_image_record(): void
    {
        $this->uploads->put('library', 'file blocking the directory');

        $this->post('/upload', ['file' => UploadedFile::fake()->createWithContent('sample.png', $this->png('red'))])
            ->assertOk()->assertJsonPath('status', false);

        $this->assertDatabaseCount('images', 0);
        $this->assertSame('file blocking the directory', $this->uploads->get('library'));
    }

    public function test_failed_image_record_does_not_leave_a_new_object_in_storage(): void
    {
        Image::creating(fn () => throw new RuntimeException('Synthetic record failure'));

        $this->post('/upload', ['file' => UploadedFile::fake()->createWithContent('sample.png', $this->png('red'))])
            ->assertOk()->assertJsonPath('status', false);

        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], $this->uploads->allFiles());
    }

    public function test_web_upload_uses_the_explicit_album_and_reuses_existing_bytes(): void
    {
        $user = Auth::user();
        $default = $user->albums()->create(['name' => 'Default']);
        $target = $user->albums()->create(['name' => 'Selected']);
        $user->configs = $user->configs->put(UserConfigKey::DefaultAlbum, $default->id);
        $user->save();
        $bytes = $this->png('red');

        $first = $this->upload($bytes);
        $selected = $this->upload($bytes, ['album_id' => (string) $target->id]);
        $unclassified = $this->upload($bytes, ['album_id' => '0']);

        $this->assertSame($default->id, $first->album_id);
        $this->assertSame($target->id, $selected->album_id);
        $this->assertNull($unclassified->album_id);
        $this->assertSame($first->pathname, $selected->pathname);
        $this->assertSame($first->pathname, $unclassified->pathname);
        $this->assertSame([$first->pathname], $this->uploads->allFiles());
        $this->assertSame(1, $default->fresh()->image_num);
        $this->assertSame(1, $target->fresh()->image_num);
        $this->assertSame(3, $user->fresh()->image_num);
    }

    public function test_web_upload_rejects_invalid_album_ids(): void
    {
        $bytes = $this->png('red');
        foreach ([null, '', '-1', '1.0', '1e0', '1x', '999999999999999999999', ['1']] as $albumId) {
            $this->post('/upload', [
                'file' => UploadedFile::fake()->createWithContent('sample.png', $bytes),
                'album_id' => $albumId,
            ])->assertOk()->assertJsonPath('status', false);
        }

        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], $this->uploads->allFiles());
    }

    public function test_web_upload_rejects_others_albums_and_deleted_albums(): void
    {
        $user = Auth::user();
        $deleted = $user->albums()->create(['name' => 'Deleted']);
        $otherUser = User::factory()->create();
        $unowned = $otherUser->albums()->create(['name' => 'Unowned']);
        $deleted->delete();
        $bytes = $this->png('red');

        foreach ([$unowned->id, $deleted->id] as $albumId) {
            $this->post('/upload', [
                'file' => UploadedFile::fake()->createWithContent('sample.png', $bytes),
                'album_id' => (string) $albumId,
            ])->assertOk()->assertJsonPath('status', false)->assertJsonPath('message', '不存在的相册');
        }

        $this->assertDatabaseCount('images', 0);
        $this->assertSame(0, $unowned->fresh()->image_num);
        $this->assertSame([], $this->uploads->allFiles());
    }

    public function test_guest_web_upload_cannot_request_an_album(): void
    {
        $target = Auth::user()->albums()->create(['name' => 'Selected']);
        Auth::guard('web')->logout();
        $bytes = $this->png('red');

        foreach (['0', (string) $target->id] as $albumId) {
            $this->post('/upload', [
                'file' => UploadedFile::fake()->createWithContent('sample.png', $bytes),
                'album_id' => $albumId,
            ])->assertOk()->assertJsonPath('status', false)->assertJsonPath('message', '请先登录后指定相册');
        }

        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], $this->uploads->allFiles());
    }

    public function test_removing_an_album_keeps_its_images_and_rejects_the_removed_upload_destination(): void
    {
        $user = Auth::user();
        $album = $user->albums()->create(['name' => 'Selected']);
        $bytes = $this->png('red');
        $image = $this->upload($bytes, ['album_id' => (string) $album->id]);

        $this->deleteJson(route('user.album.delete', $album->id))
            ->assertOk()->assertJsonPath('status', true);
        $this->deleteJson(route('user.album.delete', $album->id))
            ->assertOk()->assertJsonPath('status', false)->assertJsonPath('message', '不存在的相册');
        $this->assertSame($bytes, $this->uploads->get($image->pathname));
        $this->assertNull($image->fresh()->album_id);
        $this->assertSame(0, $user->fresh()->album_num);

        $this->post('/upload', [
            'file' => UploadedFile::fake()->createWithContent('sample.png', $bytes),
            'album_id' => (string) $album->id,
        ])->assertOk()->assertJsonPath('status', false)->assertJsonPath('message', '不存在的相册');
        $this->assertDatabaseCount('images', 1);
    }

    public function test_api_album_deletion_is_idempotent_and_recounts_only_the_owners_albums(): void
    {
        $this->enableApi();
        $user = Auth::user();
        $album = $user->albums()->create(['name' => 'Selected']);
        $remaining = $user->albums()->create(['name' => 'Remaining']);
        $user->forceFill(['album_num' => 2])->save();
        $other = User::factory()->create()->albums()->create(['name' => 'Other']);
        $bytes = $this->png('red');
        $image = $this->upload($bytes, ['album_id' => $album->id]);

        $this->deleteJson(route('user.album.delete', $other->id))->assertOk()->assertJsonPath('status', false);
        foreach ([$other, $album, $album] as $target) {
            $this->deleteJson('/api/v1/albums/'.$target->id)->assertOk()->assertJsonPath('status', true);
        }

        $this->assertModelExists($other);
        $this->assertModelExists($remaining);
        $this->assertModelMissing($album);
        $this->assertSame(1, $user->fresh()->album_num);
        $this->assertNull($image->fresh()->album_id);
        $this->assertSame($bytes, $this->uploads->get($image->pathname));
    }

    public function test_api_image_list_keeps_its_existing_fields_when_loading_link_dependencies(): void
    {
        $this->enableApi();
        $album = Auth::user()->albums()->create(['name' => 'Archive']);
        $this->upload($this->png('red'));
        $this->upload($this->png('blue'), ['album_id' => $album->id]);

        foreach ([0, $album->id] as $id) {
            $response = $this->getJson('/api/v1/images?album_id='.$id)->assertOk()
                ->assertJsonCount(1, 'data.data');
            $this->assertEqualsCanonicalizing([
                'key', 'name', 'pathname', 'origin_name', 'size', 'mimetype', 'extension', 'md5', 'sha1',
                'width', 'height', 'links', 'human_date', 'date',
            ], array_keys($response->json('data.data.0')));
        }
    }

    public function test_web_and_api_album_lists_preserve_fields_and_filter_only_the_api(): void
    {
        $this->enableApi();
        $album = Auth::user()->albums()->create(['name' => 'Selected', 'intro' => 'Match']);
        Auth::user()->albums()->create(['name' => 'Remaining']);
        User::factory()->create()->albums()->create(['name' => 'Other', 'intro' => 'Match']);
        $expected = ['id' => $album->id, 'name' => 'Selected', 'intro' => 'Match', 'image_num' => 0];

        $web = $this->getJson(route('user.albums', ['keyword' => 'Match']))->assertOk()
            ->assertJsonCount(2, 'data.albums.data');
        $this->assertContains($expected, $web->json('data.albums.data'));
        $api = $this->getJson('/api/v1/albums?keyword=Match')->assertOk();
        $this->assertSame([$expected], $api->json('data.data'));
    }

    public function test_api_upload_keeps_its_default_album_behavior_when_an_album_id_is_sent(): void
    {
        $user = Auth::user();
        $default = $user->albums()->create(['name' => 'Default']);
        $user->configs = $user->configs->put(UserConfigKey::DefaultAlbum, $default->id);
        $user->save();
        $this->enableApi();

        $response = $this->post('/api/v1/upload', [
            'file' => UploadedFile::fake()->createWithContent('sample.png', $this->png('red')),
            'album_id' => '0',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('images', ['key' => $response->json('data.key'), 'album_id' => $default->id]);
        $this->assertSame(1, $default->fresh()->image_num);
    }

    public function test_failed_targeted_upload_rolls_back_the_image_and_its_counters(): void
    {
        $user = Auth::user();
        $target = $user->albums()->create(['name' => 'Selected']);
        $this->uploads->put('library', 'file blocking the directory');

        $this->post('/upload', [
            'file' => UploadedFile::fake()->createWithContent('sample.png', $this->png('red')),
            'album_id' => (string) $target->id,
        ])->assertOk()->assertJsonPath('status', false);

        $this->assertDatabaseCount('images', 0);
        $this->assertSame(0, $target->fresh()->image_num);
        $this->assertSame(0, $user->fresh()->image_num);
        $this->assertSame('file blocking the directory', $this->uploads->get('library'));
    }

    public function test_library_keyword_matches_original_or_renamed_files_within_all_filters(): void
    {
        $user = Auth::user();
        $album = $user->albums()->create(['name' => 'Selected']);
        $bytes = $this->png('red');

        $originalMatch = $this->upload($bytes);
        $originalMatch->album_id = $album->id;
        $originalMatch->fill(['origin_name' => 'cover-original.png', 'permission' => ImagePermission::Public])->save();

        $renamedMatch = $this->upload($bytes);
        $renamedMatch->album_id = $album->id;
        $renamedMatch->fill(['alias_name' => 'cover-renamed-0.png', 'permission' => ImagePermission::Public])->save();

        $wrongAlbum = $this->upload($bytes);
        $wrongAlbum->fill(['origin_name' => 'cover-unclassified.png', 'permission' => ImagePermission::Public])->save();

        $privateMatch = $this->upload($bytes);
        $privateMatch->album_id = $album->id;
        $privateMatch->fill(['alias_name' => 'cover-private.png', 'permission' => ImagePermission::Private])->save();

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser->refresh());
        $otherUsersMatch = $this->upload($bytes);
        $otherUsersMatch->fill(['alias_name' => 'cover-other-user.png', 'permission' => ImagePermission::Public])->save();
        $this->actingAs($user);

        $response = $this->getJson(route('user.images', [
            'album_id' => $album->id,
            'permission' => 'public',
            'keyword' => 'cover',
        ]))->assertOk()->assertJsonPath('status', true);

        $this->assertEqualsCanonicalizing(
            [$originalMatch->id, $renamedMatch->id],
            array_column($response->json('data.images.data'), 'id'),
        );

        $this->getJson(route('user.images', ['permission' => 'public', 'keyword' => 'cover']))
            ->assertOk()->assertJsonPath('status', true)->assertJsonCount(1, 'data.images.data')
            ->assertJsonPath('data.images.data.0.id', $wrongAlbum->id);

        $this->getJson(route('user.images', ['album_id' => $album->id, 'permission' => 'public', 'keyword' => '0']))
            ->assertOk()->assertJsonPath('status', true)->assertJsonCount(1, 'data.images.data')
            ->assertJsonPath('data.images.data.0.id', $renamedMatch->id);
    }

    private function enableApi(): void
    {
        Config::query()->where('name', ConfigKey::IsEnableApi)->update(['value' => '1']);
        Cache::forget('configs');
    }

    private function upload(string $bytes, array $parameters = []): Image
    {
        $response = $this->post('/upload', [
            'file' => UploadedFile::fake()->createWithContent('sample.png', $bytes),
            ...$parameters,
        ])->assertOk();
        $this->assertTrue($response->json('status'), $response->json('message'));

        return Image::query()->findOrFail($response->json('data.id'));
    }

    private function png(string $color): string
    {
        $image = new Imagick();
        $image->newImage(3, 2, $color, 'png');

        return $image->getImageBlob();
    }
}

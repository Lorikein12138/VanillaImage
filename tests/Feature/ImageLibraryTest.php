<?php

namespace Tests\Feature;

use App\Enums\GroupConfigKey;
use App\Models\Image;
use App\Models\Strategy;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

    private function upload(string $bytes): Image
    {
        $response = $this->post('/upload', ['file' => UploadedFile::fake()->createWithContent('sample.png', $bytes)])
            ->assertOk();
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

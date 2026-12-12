<?php

namespace Tests\Feature;

use App\Enums\GroupConfigKey;
use App\Exceptions\UploadException;
use App\Models\Image;
use App\Services\Upload\UploadLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UploadLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_limits_do_not_query_the_image_table(): void
    {
        DB::enableQueryLog();
        app(UploadLimits::class)->check(collect(), null, '127.0.0.1');
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_guest_limits_only_count_the_same_ip(): void
    {
        $limits = app(UploadLimits::class);
        $config = collect([GroupConfigKey::LimitPerMinute => 1]);
        Image::query()->insert([
            'key' => 'guest-limit', 'uploaded_ip' => '127.0.0.1', 'created_at' => now(),
            'name' => 'sample.png', 'path' => '', 'mimetype' => 'image/png', 'extension' => 'png',
            'md5' => md5('sample'), 'sha1' => sha1('sample'),
        ]);
        $limits->check($config, null, '127.0.0.2');
        $this->expectException(UploadException::class);
        $limits->check($config, null, '127.0.0.1');
    }
}

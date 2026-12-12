<?php

namespace Tests\Unit;

use App\Services\Upload\UploadPath;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

class UploadPathTest extends TestCase
{
    public function test_expands_owner_and_original_filename_without_a_session(): void
    {
        $file = UploadedFile::fake()->create('summer.2026.PNG');
        $paths = new UploadPath();

        $this->assertSame('42/summer.2026', $paths->expand('{uid}/{filename}', $file, 42));
        $this->assertMatchesRegularExpression('/^0\/\d+\/[a-zA-Z0-9]{10}$/',
            $paths->expand('{uid}/{timestamp}/{str-random-10}', $file, null));
    }
}

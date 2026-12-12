<?php

namespace App\Services\Upload;

use App\Models\User;
use Illuminate\Http\UploadedFile;

final readonly class UploadInput
{
    // null uses the account default, zero explicitly skips the default album.
    public function __construct(
        public UploadedFile $file,
        public ?User $user,
        public ?string $ip,
        public ?int $albumId = null,
        public int|string|null $strategyId = null,
    ) {}
}

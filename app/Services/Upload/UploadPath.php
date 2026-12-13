<?php

namespace App\Services\Upload;

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

final readonly class UploadPath
{
    public function expand(string $pathname, UploadedFile $file, ?int $userId, ?CarbonImmutable $time = null): string
    {
        $time ??= CarbonImmutable::now();
        $separator = strrpos($pathname, '/');
        $nameStart = $separator === false ? 0 : $separator + 1;
        $pathname = substr($pathname, 0, $nameStart)
            .str_replace('{timestamp}', $time->format('Uu'), substr($pathname, $nameStart));

        $array = [
            '{Y}' => $time->format('Y'),
            '{y}' => $time->format('y'),
            '{m}' => $time->format('m'),
            '{d}' => $time->format('d'),
            '{timestamp}' => $time->format('U'),
            '{uniqid}' => uniqid(),
            '{md5}' => md5(microtime().Str::random()),
            '{md5-16}' => substr(md5(microtime().Str::random()), 0, 16),
            '{str-random-16}' => Str::random(),
            '{str-random-10}' => Str::random(10),
            '{filename}' => Str::replaceLast('.'.$file->getClientOriginalExtension(), '', $file->getClientOriginalName()),
            '{uid}' => $userId ?? 0,
        ];
        return str_replace(array_keys($array), array_values($array), $pathname);
    }
}

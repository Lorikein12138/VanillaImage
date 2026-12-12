<?php

namespace App\Http\Requests;

use App\Exceptions\UploadException;
use App\Services\Upload\UploadInput;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

final class ImageUploadRequest
{
    public static function input(Request $request, ?int $albumId = null): UploadInput
    {
        $file = $request->file('file');
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            throw new UploadException('请选择正确的图片文件');
        }
        $strategy = $request->input('strategy_id');
        if ($request->has('strategy_id') && ! is_string($strategy) && ! is_int($strategy)) {
            throw new UploadException('选定的策略不存在');
        }

        return new UploadInput($file, $request->user(), $request->ip(), $albumId, $strategy);
    }
}

<?php

namespace App\Http\Controllers\Common;

use App\Exceptions\UploadException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImageUploadRequest;
use App\Services\ImageService;
use App\Utils;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class UploadController extends Controller
{
    public function __invoke(Request $request, ImageService $service): Response
    {
        try {
            $albumId = null;
            if ($request->has('album_id')) {
                if (! $request->user()) {
                    throw new UploadException('请先登录后指定相册');
                }

                $value = $request->input('album_id');
                if ((! is_int($value) && ! is_string($value)) || ! ctype_digit((string) $value)) {
                    throw new UploadException('请选择正确的相册');
                }
                $albumId = filter_var(ltrim((string) $value, '0') ?: '0', FILTER_VALIDATE_INT);
                if ($albumId === false) {
                    throw new UploadException('请选择正确的相册');
                }
            }

            $image = $service->store(ImageUploadRequest::input($request, $albumId));
        } catch (UploadException $e) {
            return $this->fail($e->getMessage());
        } catch (\Throwable $e) {
            Utils::e($e, 'Web 上传文件时发生异常');
            if (config('app.debug')) {
                return $this->fail($e->getMessage());
            }
            return $this->fail('服务异常，请稍后再试');
        }
        return $this->success('上传成功', $image->setAppends(['pathname', 'links'])->only(
            'id', 'pathname', 'origin_name', 'size', 'mimetype', 'md5', 'sha1', 'links'
        ));
    }
}

<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserAvatar;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Throwable;

final class AvatarController extends Controller
{
    public function show(Request $request, User $user, string $version, UserAvatar $avatars): Response
    {
        $bytes = $avatars->read($user);
        abort_if($bytes === null || hash('sha256', $bytes) !== $version, 404);

        $response = response($bytes, 200, [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);
        $response->setEtag($version);
        $response->isNotModified($request);

        return $response;
    }

    public function save(Request $request, UserAvatar $avatars): Response
    {
        $request->validate(['avatar' => ['required', 'file', 'max:2048']], [
            'avatar.required' => '请选择头像图片。',
            'avatar.file' => '无法读取头像图片。',
            'avatar.max' => '头像大小不能超过 2 MB。',
        ]);
        $png = $avatars->prepare($request->file('avatar')->get());
        if ($png === null) {
            throw ValidationException::withMessages([
                'avatar' => '请选择有效的 JPG、PNG 或 WebP 静态图片，宽高不超过 4096 像素，总像素不超过 1200 万。',
            ]);
        }
        $user = $request->user();
        try {
            $avatars->save($user, $png);
            // An account deletion may have committed and cleaned up while the image was decoding.
            if (! $user->newQuery()->useWritePdo()->whereKey($user->id)->exists()) {
                $avatars->reset($user);

                return $this->fail('账户已失效，请重新登录。')->setStatusCode(401);
            }
        } catch (Throwable $error) {
            report($error);

            return $this->fail('头像保存失败，请稍后重试。')->setStatusCode(500);
        }

        return $this->success('头像已更新。', ['avatar' => $user->avatar]);
    }

    public function reset(Request $request, UserAvatar $avatars): Response
    {
        $user = $request->user();
        try {
            $avatars->reset($user);
        } catch (Throwable $error) {
            report($error);

            return $this->fail('恢复默认头像失败，请稍后重试。')->setStatusCode(500);
        }

        return $this->success('已恢复默认头像。', ['avatar' => $user->avatar]);
    }
}

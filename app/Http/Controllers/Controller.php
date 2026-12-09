<?php

namespace App\Http\Controllers;

use App\Enums\GroupConfigKey;
use App\Enums\Watermark\Mode;
use App\Exceptions\UploadException;
use App\Http\Result;
use App\Models\Image;
use App\Services\ImageService;
use App\Services\ImageProcessing;
use App\Services\InstallService;
use App\Utils;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests, Result;

    public function install(Request $request, InstallService $installer): View|Response
    {
        abort_unless(InstallService::allowed(), 404);

        $extensions = collect([
            ['name' => 'BCMath', 'intro' => '数学精度处理拓展'],
            ['name' => 'Ctype', 'intro' => '字符类型检测拓展'],
            ['name' => 'DOM', 'intro' => 'DOM 对象模型，用于处理文档元素'],
            ['name' => 'Fileinfo', 'intro' => '获取文件信息拓展'],
            ['name' => 'JSON', 'intro' => 'JavaScript 对象符号（JSON）'],
            ['name' => 'Mbstring', 'intro' => '多字节字符串处理拓展'],
            ['name' => 'OpenSSL', 'intro' => '加密拓展'],
            ['name' => 'PCRE', 'intro' => '正则表达式拓展'],
            ['name' => 'PDO', 'intro' => '数据库拓展'],
            ['name' => 'Tokenizer', 'intro' => '令牌处理拓展'],
            ['name' => 'XML', 'intro' => 'Xml 解析器'],
            ['name' => 'Imagick', 'intro' => '高性能图片处理拓展'],
        ])->transform(function ($item) {
            $item['result'] = extension_loaded(strtolower($item['name']));
            return $item;
        })->push([
            'name' => 'readlink、symlink 函数',
            'intro' => '读取、创建符号链接函数',
            'result' => function_exists('readlink') && function_exists('symlink'),
        ])->push([
            'name' => 'putenv、getenv 函数',
            'intro' => '设置和获取环境变量函数',
            'result' => function_exists('putenv') && function_exists('getenv'),
        ])->push([
            'name' => 'exec、shell_exec 函数',
            'intro' => '执行外部命令',
            'result' => function_exists('exec') && function_exists('shell_exec'),
        ])->push([
            'name' => 'chmod、chown、fileperms 函数',
            'intro' => '设置和获取文件、文件夹权限函数',
            'result' => function_exists('chmod') && function_exists('chown') && function_exists('fileperms'),
        ])->push([
            'name' => 'PHP 8.6',
            'intro' => '需要 PHP 8.6',
            'result' => PHP_VERSION_ID >= 80600 && PHP_VERSION_ID < 80700,
        ]);

        $status = ! $extensions->where('result', false)->isNotEmpty();

        if ($request->method() === 'POST') {
            $request->validate([
                'account.email' => 'required|email',
                'account.password' => 'required|string|between:6,32',
                'connection' => 'required|in:sqlite,mysql',
                'host' => 'nullable|string|max:255',
                'port' => 'nullable|integer|between:1,65535',
                'database' => 'nullable|string|max:512',
                'username' => 'nullable|string|max:255',
                'password' => 'nullable|string|max:1024',
            ], [], [
                'account.email' => '管理员账号邮箱',
                'account.password' => '管理员账号密码',
            ]);
            try {
                $installer->install(
                    array_replace(array_fill_keys(['host', 'port', 'database', 'username', 'password'], ''), $request->only([
                        'connection', 'host', 'port', 'database', 'username', 'password',
                    ])),
                    $request->input('account.email'),
                    $request->input('account.password'),
                    $request->ip(),
                );
            } catch (\Throwable) {
                return $this->fail('VanillaImage 安装失败，请核对数据库配置并使用空数据库。');
            }
            return $this->success();
        }

        return view('install', compact('extensions', 'status'));
    }

    public function upload(Request $request, ImageService $service): Response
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

            $image = $service->store($request, $albumId);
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

    public function output(Request $request, ImageService $service): StreamedResponse
    {
        /** @var Image $image */
        $image = Image::query()
            ->with('group')
            ->where('key', $request->route('key'))
            ->where('extension', strtolower($request->route('extension')))
            ->firstOr(fn() => abort(404));
        if (! $image->group?->configs->get(GroupConfigKey::IsEnableOriginalProtection)) {
            abort(404);
        }
        try {
            $cacheKey = "image_{$image->key}";

            if (Cache::has($cacheKey)) {
                $contents = Cache::get($cacheKey);
            } else {
                $contents = $image->filesystem()->read($image->pathname);
                $configs = collect($image->group?->configs->get(GroupConfigKey::WatermarkConfigs));

                // 是否启用了水印功能，跳过gif和ico图片
                if (
                    $image->group?->configs->get(GroupConfigKey::IsEnableWatermark) &&
                    $configs->get('mode', Mode::Overlay) == Mode::Dynamic &&
                    ! in_array($image->extension, ['ico', 'gif'])
                ) {
                    $contents = ImageProcessing::encode($service->stickWatermark($contents, $configs), $image->extension);
                }
                $cacheTtl = (int)$image->group?->configs->get(GroupConfigKey::ImageCacheTtl, 0);
                // 是否启用了缓存
                if ($cacheTtl) {
                    Cache::remember($cacheKey, $cacheTtl, fn () => $contents);
                } else {
                    if (Cache::has($cacheKey)) Cache::forget($cacheKey);
                }
            }
        } catch (FilesystemException $e) {
            Utils::e($e, '图片输出时出现异常');
            abort(404);
        }

        $mimetype = $image->mimetype;

        // ico 图片直接输出，不经过 InterventionImage 处理
        if ($image->extension === 'ico') {
            goto out;
        }

        // 浏览器无法预览的图片，改为 png 格式输出
        if (in_array($image->extension, ['psd', 'tif', 'bmp'])) {
            $mimetype = 'image/png';
            $contents = ImageProcessing::encode(ImageProcessing::flatten(ImageProcessing::read($contents)), 'png');
        }

        out:

        return \response()->stream(function () use ($contents) {
            echo $contents;
        }, headers: ['Content-type' => $mimetype, 'X-Content-Type-Options' => 'nosniff']);
    }
}

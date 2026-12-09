<?php

namespace App\Services;

use AlibabaCloud\Client\AlibabaCloud;
use AlibabaCloud\Green\Green;
use App\Enums\ConfigKey;
use App\Enums\GroupConfigKey;
use App\Enums\ImagePermission;
use App\Enums\Scan\AliyunOption;
use App\Enums\Scan\NsfwJsOption;
use App\Enums\Scan\TencentOption;
use App\Enums\Strategy\CosOption;
use App\Enums\Strategy\FtpOption;
use App\Enums\Strategy\KodoOption;
use App\Enums\Strategy\MinioOption;
use App\Enums\Strategy\OssOption;
use App\Enums\Strategy\S3Option;
use App\Enums\Strategy\SftpOption;
use App\Enums\Strategy\UssOption;
use App\Enums\Strategy\WebDavOption;
use App\Enums\StrategyKey;
use App\Enums\UserConfigKey;
use App\Enums\UserStatus;
use App\Enums\Watermark\FontOption;
use App\Enums\Watermark\ImageOption;
use App\Enums\Watermark\Mode;
use App\Exceptions\UploadException;
use App\Models\Group;
use App\Models\Image;
use App\Models\Strategy;
use App\Models\User;
use App\Utils;
use Aws\S3\S3Client;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Imagick;
use ImagickDraw;
use ImagickPixel;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemException;
use League\Flysystem\Ftp\FtpAdapter;
use League\Flysystem\Ftp\FtpConnectionOptions;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\PhpseclibV3\SftpAdapter;
use League\Flysystem\PhpseclibV3\SftpConnectionProvider;
use League\Flysystem\WebDAV\WebDAVAdapter;
use Overtrue\Flysystem\Cos\CosAdapter;
use Overtrue\Flysystem\Qiniu\QiniuAdapter;
use Sabre\DAV\Client;
use TencentCloud\Common\Credential;
use TencentCloud\Common\Profile\ClientProfile;
use TencentCloud\Common\Profile\HttpProfile;
use TencentCloud\Ims\V20201229\ImsClient;
use TencentCloud\Ims\V20201229\Models\ImageModerationRequest;
use WispX\Flysystem\Upyun\UpyunAdapter;
use Zing\Flysystem\Oss\OssAdapter;
use OSS\OssClient;
use Throwable;

class ImageService
{
    /**
     * @param  Request  $request
     * @param  int|null $albumId 缺省时使用默认相册，0 表示未分类
     * @return Image
     * @throws UploadException
     */
    public function store(Request $request, ?int $albumId = null): Image
    {
        $file = $request->file('file');
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            throw new UploadException('请选择正确的图片文件');
        }

        if (Auth::guest() && !Utils::config(ConfigKey::IsAllowGuestUpload, true)) {
            throw new UploadException('管理员关闭了游客上传');
        }

        $image = new Image();
        /** @var User|null $user */
        $user = $request->user();

        /** @var Group $group */
        $group = ! is_null($user) ? $user->group : Group::query()->where('is_guest', true)->first();
        // 组配置
        $configs = $group->configs;
        // 储存策略
        $strategies = $group->strategies()->get();
        if ($strategies->isEmpty()) {
            throw new UploadException('没有可用的储存，请联系管理员。');
        }

        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, $configs->get(GroupConfigKey::AcceptedFileSuffixes))) {
            throw new UploadException('不支持的文件类型');
        }

        if ($file->getSize() / 1024 > $configs->get(GroupConfigKey::MaximumFileSize)) {
            throw new UploadException("图片大小超出限制");
        }
        $imageInfo = @getimagesize($file->getRealPath());
        $expectedExtension = match ($extension) {
            'jpeg', 'jpg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG,
            'gif' => IMAGETYPE_GIF, 'tif', 'tiff' => [IMAGETYPE_TIFF_II, IMAGETYPE_TIFF_MM],
            'bmp' => IMAGETYPE_BMP, 'ico' => IMAGETYPE_ICO, 'psd' => IMAGETYPE_PSD,
            'webp' => IMAGETYPE_WEBP, 'avif' => IMAGETYPE_AVIF,
            default => [],
        };
        if (! $imageInfo || ! in_array($imageInfo[2], (array) $expectedExtension, true)) {
            throw new UploadException('不支持的文件类型');
        }

        // 图片所属组
        $image->group_id = $group->id;
        // 图片默认权限
        $image->permission = ImagePermission::Private;

        if ($request->has('strategy_id')) {
            if (! $strategy = $strategies->find($request->input('strategy_id'))) {
                throw new UploadException('选定的策略不存在');
            }
        } else {
            // 没有指定则选择第一个策略
            $strategy = $strategies->first();
        }

        $image->strategy_id = $strategy->id;

        // 默认储存策略
        if (! is_null($user)) {
            if (Utils::config(ConfigKey::IsUserNeedVerify) && ! $user->email_verified_at) {
                throw new UploadException('账户未验证');
            }

            if ($user->status !== UserStatus::Normal) {
                throw new UploadException('账号状态异常');
            }

            if ($file->getSize() / 1024 + $user->images()->sum('size') > $user->capacity) {
                throw new UploadException('储存空间不足');
            }

            if ($albumId !== null) {
                if ($albumId > 0) {
                    if (! $user->albums()->whereKey($albumId)->exists()) {
                        throw new UploadException('不存在的相册');
                    }
                    $image->album_id = $albumId;
                }
            } elseif (($defaultAlbumId = $user->configs->get(UserConfigKey::DefaultAlbum))
                && $user->albums()->where('id', $defaultAlbumId)->exists()) {
                $image->album_id = $defaultAlbumId;
            }

            $image->user_id = $user->id;
            // 用户设置的图片默认权限
            $image->permission = $user->configs->get(UserConfigKey::DefaultPermission, ImagePermission::Private);
        }

        // 上传频率限制
        $this->rateLimiter($configs, $request);

        // 图片处理，跳过 ico 于 gif
        if (! in_array($extension, ['ico', 'gif'])) {
            // 图片保存质量与格式
            $quality = $configs->get(GroupConfigKey::ImageSaveQuality, 100);
            $format = $configs->get(GroupConfigKey::ImageSaveFormat);
            if ($quality < 100 || $format) {
                // 获取拓展名，判断是否需要转换
                $format = $format ?: $extension;
                $filename = Str::replaceLast($extension, $format, $file->getClientOriginalName());
                $path = $file->getRealPath();
                $processed = ImageProcessing::read(file_get_contents($path));
                if (file_put_contents($path, ImageProcessing::encode($processed, $format, (int) $quality)) === false) {
                    throw new UploadException('图片处理失败');
                }
                clearstatcache(true, $path);
                $file = new UploadedFile($path, $filename);
                // 重新设置拓展名
                $extension = $format;
            }

            // 是否启用水印，覆盖原图片
            if (
                $configs->get(GroupConfigKey::IsEnableWatermark) &&
                collect($configs->get(GroupConfigKey::WatermarkConfigs))->get('mode', Mode::Overlay) == Mode::Overlay
            ) {
                $path = $file->getRealPath();
                $watermarkImage = $this->stickWatermark(file_get_contents($path), collect($configs->get(GroupConfigKey::WatermarkConfigs)));
                if (file_put_contents($path, ImageProcessing::encode($watermarkImage, $extension, (int) $quality)) === false) {
                    throw new UploadException('图片处理失败');
                }
                clearstatcache(true, $path);
                $file = new UploadedFile($path, $file->getClientOriginalName());
            }
        }

        $filename = $this->replacePathname(
            $configs->get(GroupConfigKey::PathNamingRule).'/'.$configs->get(GroupConfigKey::FileNamingRule), $file,
        );
        $pathname = ltrim($filename.".{$extension}", '/');

        [$width, $height] = @getimagesize($file->getRealPath()) ?: [400, 400];

        $image->fill([
            'md5' => md5_file($file->getRealPath()),
            'sha1' => sha1_file($file->getRealPath()),
            'path' => str_contains($pathname, '/') ? dirname($pathname) : '',
            'name' => basename($pathname),
            'origin_name' => $file->getClientOriginalName(),
            'size' => $file->getSize() / 1024,
            'mimetype' => $file->getMimeType(),
            'extension' => strtolower($extension),
            'width' => $width,
            'height' => $height,
            'is_unhealthy' => false,
            'uploaded_ip' => $request->ip(),
        ]);

        // 增加当前用户的图片数量和相册图片数量
        $updateNum = function ($method) use ($user, $image) {
            DB::transaction(function () use ($method, $user, $image) {
                if (! is_null($user)) {
                    $user->{$method}('image_num');
                }
                if (! is_null($image->album)) {
                    $image->album->{$method}('image_num');
                }
            });
        };

        $this->persistUpload($image, $file, $updateNum, $albumId);

        // 图片检测，跳过 tif、ico 以及 psd 格式
        if ($configs->get(GroupConfigKey::IsEnableScan) && ! in_array($extension, ['psd', 'ico', 'tif'])) {
            $scanConfigs = $configs->get(GroupConfigKey::ScanConfigs);
            if ($this->scan(
                driver: $scanConfigs['driver'],
                configs: collect($scanConfigs['drivers'][$scanConfigs['driver']]),
                image: $image,
                file: $file,
            )) {
                // 标记 or 删除
                if ($configs->get(GroupConfigKey::ScannedAction) === 'delete') {
                    $image->delete();
                    $updateNum('decrement');
                    throw new UploadException('图片涉嫌违规，禁止上传。');
                } else {
                    $image->is_unhealthy = true;
                    $image->save();
                }
            }
        }

        // 生成缩略图
        $this->makeThumbnail($image, $file);

        return $image;
    }

    private function persistUpload(Image $image, UploadedFile $file, Closure $updateNum, ?int $albumId): void
    {
        try {
            DB::transaction(function () use ($image, $file, $updateNum, $albumId) {
                Strategy::lockStorage();
                if ($albumId > 0 && ! $image->album()->where('user_id', $image->user_id)->lockForUpdate()->first()) {
                    throw new UploadException('不存在的相册');
                }
                $strategy = Strategy::query()->findOrFail($image->strategy_id);

                $images = Image::query()->where('strategy_id', $strategy->id);
                $existing = (clone $images)->where('md5', $image->md5)->where('sha1', $image->sha1)->latest('id')->first();
                if ($existing && $this->imagesInDirectory($images, $existing->path)->where('name', $existing->name)
                    ->where(fn (Builder $query) => $query->where('md5', '<>', $image->md5)->orWhere('sha1', '<>', $image->sha1))
                    ->exists()) {
                    // Older uploads could have written different bytes to the same path.
                    $existing = null;
                }
                $filesystem = null;
                $newPath = null;

                try {
                    if ($existing) {
                        $image->fill($existing->only('path', 'name'));
                    } else {
                        $filesystem = new Filesystem($this->getAdapter($strategy));
                        $paths = $this->imagesInDirectory($images, $image->path);
                        $stem = Str::beforeLast($image->name, '.');
                        while ((clone $paths)->where('name', $image->name)->exists() || $filesystem->fileExists($image->pathname)) {
                            $suffix = '-'.Str::random(10).'.'.$image->extension;
                            $image->name = mb_strcut($stem, 0, 255 - strlen($suffix), 'UTF-8').$suffix;
                        }
                    }

                    // Complete the database writes before creating a new storage object.
                    if (! $image->save()) {
                        throw new UploadException('图片记录保存失败');
                    }
                    $updateNum('increment');

                    if ($filesystem !== null) {
                        $handle = fopen($file->getRealPath(), 'rb');
                        if ($handle === false) {
                            throw new UploadException('图片上传失败');
                        }
                        $newPath = $image->pathname;
                        try {
                            $filesystem->writeStream($newPath, $handle);
                        } finally {
                            if (is_resource($handle)) {
                                fclose($handle);
                            }
                        }
                    }
                } catch (Throwable $error) {
                    if ($newPath !== null && DB::connection()->getPdo()->inTransaction()) {
                        try {
                            $filesystem->delete($newPath);
                        } catch (Throwable $cleanupError) {
                            Utils::e($cleanupError, '清理未完成的图片上传时出现异常');
                        }
                    }
                    throw $error;
                }
            });
        } catch (FilesystemException $e) {
            Utils::e($e, '保存图片时出现异常');
            throw new UploadException(config('app.debug', false) ? $e->getMessage() : '图片上传失败');
        } catch (UploadException $e) {
            throw $e;
        } catch (Throwable $e) {
            Utils::e($e, '保存图片记录时出现异常');
            throw new UploadException('图片记录保存失败');
        }
    }

    private function imagesInDirectory(Builder $images, ?string $path): Builder
    {
        return (clone $images)->where(function (Builder $query) use ($path) {
            $query->where('path', $path ?? '');
            if ($path === null || $path === '') {
                $query->orWhereNull('path');
            }
        });
    }

    public function getAdapter(Strategy $strategy): FilesystemAdapter
    {
        $configs = $strategy->configs;
        return match ($strategy->key) {
            StrategyKey::Local => new LocalFilesystemAdapter(
                location: LocalMedia::root($strategy)
            ),
            StrategyKey::S3 => new AwsS3V3Adapter(
                client: new S3Client([
                    'credentials' => [
                        'key'    => $configs->get(S3Option::AccessKeyId),
                        'secret' => $configs->get(S3Option::SecretAccessKey)
                    ],
                    'endpoint' => $configs->get(S3Option::Endpoint),
                    'region' => $configs->get(S3Option::Region),
                    'version' => '2006-03-01',
                ]),
                bucket: $configs->get(S3Option::Bucket),
            ),
            StrategyKey::Oss => new OssAdapter(
                ossClient: new OssClient($configs->get(
                    OssOption::AccessKeyId),
                    $configs->get(OssOption::AccessKeySecret),
                    $configs->get(OssOption::Endpoint),
                ),
                bucket: $configs->get(OssOption::Bucket),
            ),
            StrategyKey::Cos => new CosAdapter($configs->only([
                CosOption::AppId, CosOption::SecretId, CosOption::SecretKey, CosOption::Region, CosOption::Bucket,
            ])->toArray()),
            StrategyKey::Kodo => new QiniuAdapter(
                accessKey: $configs->get(KodoOption::AccessKey),
                secretKey: $configs->get(KodoOption::SecretKey),
                bucket: $configs->get(KodoOption::Bucket),
                domain: $configs->get(KodoOption::Url),
            ),
            StrategyKey::Uss => new UpyunAdapter(
                service: $configs->get(UssOption::Service),
                operator: $configs->get(UssOption::Operator),
                password: $configs->get(UssOption::Password),
                domain: $configs->get(UssOption::Url),
            ),
            StrategyKey::Sftp => new SftpAdapter(
                connectionProvider: new SftpConnectionProvider(
                    host: $configs->get(SftpOption::Host),
                    username: $configs->get(SftpOption::Username),
                    password: $configs->get(SftpOption::Password),
                    privateKey: $configs->get(SftpOption::PrivateKey),
                    passphrase: (string)$configs->get(SftpOption::Passphrase),
                    port: (int)$configs->get(SftpOption::Port),
                    useAgent: (bool)$configs->get(SftpOption::UseAgent)
                ),
                root: $configs->get(SftpOption::Root),
            ),
            StrategyKey::Ftp => new FtpAdapter(
                connectionOptions: FtpConnectionOptions::fromArray([
                    'host' => $configs->get(FtpOption::Host),
                    'root' => $configs->get(FtpOption::Root),
                    'port' => (int)$configs->get(FtpOption::Port),
                    'ssl' => (bool)$configs->get(FtpOption::Ssl),
                    'username' => $configs->get(FtpOption::Username),
                    'password' => $configs->get(FtpOption::Password),
                    'passive' => (bool)$configs->get(FtpOption::Passive),
                    'timeout' => 30,
                ]),
            ),
            StrategyKey::Webdav => new WebDAVAdapter(new Client([
                'baseUri' => $configs->get(WebDavOption::BaseUri),
                'userName' => $configs->get(WebDavOption::Username),
                'password' => $configs->get(WebDavOption::Password)
            ])),
            StrategyKey::Minio => new AwsS3V3Adapter(
                client: new S3Client([
                    'credentials' => [
                        'key'    => $configs->get(MinioOption::AccessKey),
                        'secret' => $configs->get(MinioOption::SecretKey)
                    ],
                    'endpoint' => $configs->get(MinioOption::Endpoint),
                    'region' => $configs->get(MinioOption::Region),
                    'version' => '2006-03-01',
                ]),
                bucket: $configs->get(MinioOption::Bucket),
            ),
        };
    }

    /**
     * @throws UploadException
     */
    protected function rateLimiter(Collection $configs, Request $request)
    {
        /** @var User|null $user */
        $user = $request->user();
        $carbon = Carbon::now();
        $array = [
            'minute' => ['key' => GroupConfigKey::LimitPerMinute, 'str' => '分钟'],
            'hours' => ['key' => GroupConfigKey::LimitPerHour, 'str' => '小时'],
            'days' => ['key' => GroupConfigKey::LimitPerDay, 'str' => '天'],
            'weeks' => ['key' => GroupConfigKey::LimitPerWeek, 'str' => '周'],
            'months' => ['key' => GroupConfigKey::LimitPerMonth, 'str' => '月'],
        ];

        foreach ($array as $key => $item) {
            $value = $configs->get($item['key'], 0);
            $count = Image::query()->whereBetween('created_at', [
                $carbon->parse("-1 {$key}"), $carbon,
            ])->when(! is_null($user), function (Builder $builder) use ($user) {
                $builder->where('user_id', $user->id);
            }, function (Builder $builder) use ($request) {
                $builder->where('uploaded_ip', $request->ip())->whereNull('user_id');
            })->count();

            if ($value && $count >= $value) {
                throw new UploadException("每{$item['str']}内你最多可以上传 {$value} 张图片");
            }
        }
    }

    /**
     * 检测图片是否违规
     *
     * @param $driver
     * @param  Collection  $configs
     * @param  Image  $image
     * @param  UploadedFile $file
     * @return bool true=违规
     * @throws UploadException
     */
    public function scan($driver, Collection $configs, Image $image, UploadedFile $file): bool
    {
        $flag = false;
        try {
            if ($driver === 'tencent') {
                // 图片大小不得超过 5mb
                if ($file->getSize() >= 5242880) {
                    return false;
                }

                $cred = new Credential($configs->get(TencentOption::SecretId), $configs->get(TencentOption::SecretKey));
                $httpProfile = new HttpProfile();
                $httpProfile->setEndpoint($configs->get(TencentOption::Endpoint));
                $clientProfile = new ClientProfile();
                $clientProfile->setHttpProfile($httpProfile);
                $client = new ImsClient($cred, $configs->get(TencentOption::Region), $clientProfile);
                $req = new ImageModerationRequest();
                $params = [
                    "FileContent" => base64_encode($file->getContent()),
                ];
                if ($configs->get(TencentOption::BizType)) {
                    $params['BizType'] = $configs->get(TencentOption::BizType);
                }
                $req->fromJsonString(json_encode($params));
                $resp = $client->ImageModeration($req);

                if ($resp->getSuggestion() === 'Block') {
                    $flag = true;
                }
            }

            if ($driver === 'aliyun') {
                // 20 mb以内、宽高不超过 30000px
                if ($file->getSize() >= 20971520 || $image->width >= 30000 || $image->height >= 30000) {
                    return false;
                }

                AlibabaCloud::accessKeyClient(
                    $configs->get(AliyunOption::AccessKeyId),
                    $configs->get(AliyunOption::AccessKeySecret),
                )->regionId($configs->get(AliyunOption::RegionId))->asDefaultClient();
                $task = ['dataId' => $image->id, 'url' => $image->url];
                $response = Green::v20180509()->imageSyncScan()->body(json_encode([
                    'tasks' => [$task],
                    'scenes' => $configs->get(AliyunOption::Scenes),
                    'bizType' => $configs->get(AliyunOption::BizType)
                ]))->request();
                if (200 != $response->get('code')) {
                    throw new \Exception("detect not success. code:" . $response->get('code'));
                }
                if ($result = $response->data[0] ?? null) {
                    if (200 == $result->code) {
                        foreach ($result->results as $item) {
                            if ($item->suggestion === 'block') {
                                $flag = true;
                            }
                        }
                    }
                }
            }

            if ($driver === 'nsfwjs') {
                // 不支持 bmp 格式
                if ($image->extension === 'bmp') {
                    return false;
                }
                $response = Http::timeout(180)->withOptions(['timeout' => 180])->attach(
                    $configs->get(NsfwJsOption::AttrName, 'image'), $file->getContent(), $file->getClientOriginalName(),
                )->post($configs->get(NsfwJsOption::ApiUrl));
                $ratio = $configs->get(NsfwJsOption::Threshold, 60) / 100;

                if ($response->json('hentai', 0.00) >= $ratio) {
                    $flag = true;
                }

                if ($response->json('porn', 0.00) >= $ratio) {
                    $flag = true;
                }

                if ($response->json('sexy', 0.00) >= $ratio) {
                    $flag = true;
                }
            }
        } catch (\Throwable $e) {
            throw new UploadException('Scan: '.$e->getMessage());
        }

        return $flag;
    }

    public function stickWatermark(string $bytes, Collection $configs): Imagick
    {
        $driver = $configs->get('driver');
        $options = collect($configs->get('drivers')[$driver] ?? []);
        $image = ImageProcessing::flatten(ImageProcessing::read($bytes));
        $watermark = $driver === 'image' ? $this->imageWatermark($options) : $this->fontWatermark($options);
        $position = $options->get(FontOption::Position, 'bottom-right');
        $x = (int) $options->get(FontOption::X, 10);
        $y = (int) $options->get(FontOption::Y, 10);
        $width = $image->getImageWidth();
        $height = $image->getImageHeight();
        $watermarkWidth = $watermark->getImageWidth();
        $watermarkHeight = $watermark->getImageHeight();

        if ($position === 'tiled') {
            $stepX = max($watermarkWidth, $watermarkWidth + $x, 1);
            $stepY = max($watermarkHeight, $watermarkHeight + $y, 1);
            if (ceil($width / $stepX) * ceil($height / $stepY) > 10000) {
                throw new \ImagickException('Watermark tiling exceeds the image processing limit.');
            }
            for ($left = 0; $left < $width; $left += $stepX) {
                for ($top = 0; $top < $height; $top += $stepY) {
                    $image->compositeImage($watermark, Imagick::COMPOSITE_OVER, $left, $top);
                }
            }
        } else {
            $x = match ($position) {
                'top', 'center', 'bottom' => (int) (($width - $watermarkWidth) / 2) + $x,
                'top-right', 'right', 'bottom-right' => $width - $watermarkWidth - $x,
                default => $x,
            };
            $y = match ($position) {
                'left', 'center', 'right' => (int) (($height - $watermarkHeight) / 2) + $y,
                'bottom-left', 'bottom', 'bottom-right' => $height - $watermarkHeight - $y,
                default => $y,
            };
            $image->compositeImage($watermark, Imagick::COMPOSITE_OVER, $x, $y);
        }

        return $image;
    }

    public function makeThumbnail(Image $image, mixed $data, int $max = 400, bool $force = false): void
    {
        $path = $image->thumbnailStoragePath();
        if (is_file($path) && ! $force) {
            return;
        }
        $temporary = null;
        try {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            $bytes = $data instanceof UploadedFile ? file_get_contents($data->getRealPath()) : $data;
            $thumbnail = ImageProcessing::thumbnail(ImageProcessing::read($bytes), $max);
            $temporary = tempnam(dirname($path), '.thumbnail-');
            if ($temporary === false || file_put_contents($temporary, $thumbnail) !== strlen($thumbnail)
                || ! rename($temporary, $path)) {
                throw new \RuntimeException('Failed to save image thumbnail.');
            }
        } catch (\Throwable $e) {
            Utils::e($e, '生成缩略图时出现异常');
        } finally {
            if (is_string($temporary) && is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    private function imageWatermark(Collection $options): Imagick
    {
        $path = ImageProcessing::asset((string) $options->get(ImageOption::Image));
        $image = ImageProcessing::flatten(ImageProcessing::read(file_get_contents($path)));
        $opacity = (int) $options->get(ImageOption::Opacity, 0);
        $angle = (int) $options->get(ImageOption::Rotate, 0);
        $width = (int) $options->get(ImageOption::Width, 0);
        $height = (int) $options->get(ImageOption::Height, 0);
        if ($opacity > 0 && $opacity < 100) {
            $image->setImageAlphaChannel(Imagick::ALPHACHANNEL_ACTIVATE);
            $image->evaluateImage(Imagick::EVALUATE_MULTIPLY, $opacity / 100, Imagick::CHANNEL_ALPHA);
        }
        if ($angle) {
            $image->rotateImage(new ImagickPixel('transparent'), -$angle);
        }
        $scale = min(
            $width > 0 ? $width / $image->getImageWidth() : 1,
            $height > 0 ? $height / $image->getImageHeight() : 1,
            1,
        );
        if ($scale < 1) {
            $image->thumbnailImage(max(1, (int) ($image->getImageWidth() * $scale)),
                max(1, (int) ($image->getImageHeight() * $scale)));
        }
        $image->setImagePage(0, 0, 0, 0);

        return $image;
    }

    private function fontWatermark(Collection $options): Imagick
    {
        $draw = new ImagickDraw();
        $draw->setFont(ImageProcessing::asset((string) $options->get(FontOption::Font)));
        $draw->setFontSize(max(1, min(512, (int) $options->get(FontOption::Size, 50))));
        $draw->setFillColor(ImageProcessing::pixel((string) $options->get(FontOption::Color, '000000')));
        $text = mb_substr(urldecode($options->get(FontOption::Text, Utils::config(ConfigKey::AppName))), 0, 256);
        $image = new Imagick();
        $metrics = $image->queryFontMetrics($draw, $text);
        $image->newImage(max(1, (int) ceil($metrics['textWidth']) + 2),
            max(1, (int) ceil($metrics['textHeight']) + 2), new ImagickPixel('transparent'), 'png');
        $image->annotateImage($draw, 0, $metrics['ascender'], 0, $text);
        $angle = (int) $options->get(FontOption::Angle, 0);
        if ($angle) {
            $image->rotateImage(new ImagickPixel('transparent'), -$angle);
        }
        $image->setImagePage(0, 0, 0, 0);

        return $image;
    }

    protected function replacePathname(string $pathname, UploadedFile $file): string
    {
        $array = [
            '{Y}' => date('Y'),
            '{y}' => date('y'),
            '{m}' => date('m'),
            '{d}' => date('d'),
            '{timestamp}' => time(),
            '{uniqid}' => uniqid(),
            '{md5}' => md5(microtime().Str::random()),
            '{md5-16}' => substr(md5(microtime().Str::random()), 0, 16),
            '{str-random-16}' => Str::random(),
            '{str-random-10}' => Str::random(10),
            '{filename}' => Str::replaceLast('.'.$file->getClientOriginalExtension(), '', $file->getClientOriginalName()),
            '{uid}' => Auth::check() ? Auth::id() : 0,
        ];
        return str_replace(array_keys($array), array_values($array), $pathname);
    }
}

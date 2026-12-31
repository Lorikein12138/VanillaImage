<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\ConfigKey;
use App\Mail\Test;
use App\Models\Config;
use App\Services\SiteBranding;
use App\Services\Seo;
use App\Utils;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function saveBranding(Request $request, string $kind, SiteBranding $branding): RedirectResponse
    {
        $validation = validator($request->all(), ['image' => ['required', 'file', 'max:512']], [
            'image.required' => '请选择图片。',
            'image.file' => '无法读取上传的图片。',
            'image.max' => '图片大小不能超过 512 KB。',
        ]);
        if ($validation->fails()) {
            return $this->brandingRedirect($kind)->withErrors($validation, $kind);
        }

        $bytes = $request->file('image')->get();
        if ($bytes === false || ! $branding->accepts($bytes, $kind)) {
            return $this->brandingRedirect($kind)->withErrors(['image' => '图片格式不受支持，宽高须在 1 至 2048 像素之间。'], $kind);
        }

        try {
            $branding->save($kind, $bytes);
        } catch (\Throwable $error) {
            report($error);

            return $this->brandingRedirect($kind)->withErrors(['image' => '保存失败，请检查持久化目录的写入权限。'], $kind);
        }

        return $kind === 'share-cover'
            ? $this->brandingRedirect($kind)->with('seo-cover-status', '分享封面已更新。')
            : $this->brandingRedirect($kind)->with('branding-status', '网站标识已更新。');
    }

    public function resetBranding(string $kind, SiteBranding $branding): RedirectResponse
    {
        try {
            $branding->reset($kind);
        } catch (\Throwable $error) {
            report($error);

            return $this->brandingRedirect($kind)->withErrors(['image' => '恢复默认失败，请检查持久化目录的写入权限。'], $kind);
        }

        return $kind === 'share-cover'
            ? $this->brandingRedirect($kind)->with('seo-cover-status', '已恢复默认分享封面。')
            : $this->brandingRedirect($kind)->with('branding-status', '已恢复默认标识。');
    }

    private function brandingRedirect(string $kind): RedirectResponse
    {
        return redirect(route('admin.settings').($kind === 'share-cover' ? '#site-seo' : '#site-branding'));
    }

    public function index(): View
    {
        $configs = Utils::config();
        return view('admin.setting.index', compact('configs'));
    }

    public function save(Request $request): Response
    {
        foreach ($request->except(Seo::SETTINGS) as $key => $value) {
            Config::query()->where('name', $key)->update(['value' => $value]);
        }
        Cache::forget('configs');
        return $this->success('保存成功');
    }

    public function saveSeo(Request $request): Response
    {
        $values = $request->validate([
            ConfigKey::SeoTitle => ['sometimes', 'nullable', 'string', 'max:255'],
            ConfigKey::SiteKeywords => ['sometimes', 'nullable', 'string'],
            ConfigKey::SiteDescription => ['sometimes', 'nullable', 'string'],
            ConfigKey::SeoCanonicalUrl => ['sometimes', 'nullable', 'string', 'max:2048', function ($attribute, $value, $fail) {
                if (Seo::normalizeRoot($value) === null) {
                    $fail('请输入有效的 HTTP 或 HTTPS 站点根网址。');
                }
            }],
            ConfigKey::SeoIndexImages => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists(ConfigKey::SeoCanonicalUrl, $values)) {
            $values[ConfigKey::SeoCanonicalUrl] = Seo::normalizeRoot($values[ConfigKey::SeoCanonicalUrl] ?? '') ?? '';
        }
        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                Config::query()->upsert([['name' => $key, 'value' => $value ?? '']], ['name'], ['value']);
            }
        });
        Cache::forget('configs');

        return $this->success('保存成功');
    }

    public function mailTest(Request $request): Response
    {
        try {
            Mail::to($request->post('email'))->send(new Test());
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }
        return $this->success('发送成功');
    }

    public function checkUpdate(): Response
    {
        return $this->fail('请通过 VanillaImage 容器镜像更新服务。');
    }

    public function upgrade(): Response
    {
        return $this->checkUpdate();
    }

    public function upgradeProgress(): Response
    {
        return $this->checkUpdate();
    }
}

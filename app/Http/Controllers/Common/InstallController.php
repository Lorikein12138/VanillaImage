<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Services\InstallService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

final class InstallController extends Controller
{
    public function __invoke(Request $request, InstallService $installer): View|Response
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
}

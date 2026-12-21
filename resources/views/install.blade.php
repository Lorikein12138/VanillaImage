<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="relative min-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, follow">
    <title>VanillaImage 安装程序</title>

    <meta name="theme-color" content="#F7F4ED">
    @include('layouts.assets')
    @include('layouts.interface')

    <script src="{{ asset('js/app.js') }}"></script>
</head>
<body>
<header class="site-header">
    <div class="site-header-inner">
        <span class="site-brand"><img class="site-brand-mark" src="{{ app(\App\Services\SiteBranding::class)->url('logo') }}" width="34" height="34" alt=""><span>VanillaImage</span></span>
    </div>
</header>
<main class="install-shell">
    <h1>安装 VanillaImage</h1>
    <ol class="install-steps" aria-label="安装进度">
        <li aria-current="step">环境检查</li>
        <li>数据库与账户</li>
        <li>完成</li>
    </ol>
    <section id="checking" class="install-panel">
        <h2 class="mb-4" tabindex="-1">{{ $status ? '运行环境已就绪' : '请修复未通过的检查项' }}</h2>
        <details class="install-checks" @if(!$status) open @endif>
            <summary>环境检查 · {{ $extensions->where('result', true)->count() }} / {{ $extensions->count() }} 项通过</summary>
            <dl>
                @foreach($extensions as $extension)
                    <div>
                        <dt>{{ $extension['name'] }}<small>{{ $extension['intro'] }}</small></dt>
                        <dd class="{{ $extension['result'] ? 'text-green-500' : 'text-red-500' }}">
                            <i aria-hidden="true" class="fas {{ $extension['result'] ? 'fa-check' : 'fa-times' }}"></i>
                            <span class="sr-only">{{ $extension['result'] ? '通过' : '未通过' }}</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </details>
        <p class="mt-4">准备一个空数据库，并确认应用可写入配置和储存目录。</p>
        <div class="install-actions">
            @if($status)
                <button type="button" id="next" class="vi-button">下一步</button>
            @else
                <a href="{{ route('install') }}">重新检查</a>
            @endif
        </div>
    </section>
    <section id="installing" class="install-panel hidden">
        <h2 tabindex="-1">配置数据库和管理员账号</h2>
        <form id="install-form" method="post">
            <div class="profile-grid">
                <div class="profile-wide">
                    <x-label for="connection" value="数据库类型" />
                    <x-select id="connection" name="connection">
                        <option value="mysql">MySQL</option>
                        <option value="sqlite">SQLite</option>
                    </x-select>
                </div>
                <div>
                    <x-label for="host" value="连接地址" />
                    <x-input type="text" name="host" id="host" required value="127.0.0.1" />
                </div>
                <div>
                    <x-label for="port" value="端口" />
                    <x-input type="number" name="port" id="port" min="1" max="65535" value="3306" />
                </div>
                <div class="profile-wide">
                    <x-label for="database" value="数据库名称" />
                    <x-input type="text" name="database" id="database" aria-describedby="database-hint" required />
                    <p id="database-hint" class="text-sm mt-1"></p>
                </div>
                <div>
                    <x-label for="username" value="数据库用户名" />
                    <x-input type="text" name="username" id="username" required value="root" autocomplete="off" />
                </div>
                <div>
                    <x-label for="password" value="数据库密码" />
                    <x-input type="password" name="password" id="password" autocomplete="off" />
                </div>
                <div>
                    <x-label for="email" value="管理员邮箱" />
                    <x-input type="email" name="account[email]" id="email" autocomplete="email" required />
                </div>
                <div>
                    <x-label for="admin-password" value="管理员密码" />
                    <x-input type="password" name="account[password]" id="admin-password" autocomplete="new-password"
                             minlength="6" maxlength="32" placeholder="6 至 32 个字符" required />
                </div>
            </div>
            <p id="response" class="vi-message vi-message-error hidden" role="alert"></p>
            <div class="install-actions">
                <button type="button" id="back" class="vi-button vi-button-secondary">上一步</button>
                <button type="submit" id="install" class="vi-button">立即安装</button>
            </div>
        </form>
    </section>
    <section id="success" class="install-panel hidden">
        <h2 tabindex="-1">安装完成</h2>
        <p class="mt-3">使用刚才创建的管理员账号登录，然后在系统设置中配置站点。</p>
        <div class="install-actions">
            <a href="{{ route('/') }}">前往首页</a>
            <a href="{{ route('login') }}" class="vi-button">登录</a>
        </div>
        <a href="https://github.com/Lorikein12138/VanillaImage" target="_blank" rel="noopener noreferrer">安装与更新文档</a>
    </section>
</main>
<script>
    $('#next, #back').on('click', function () {
        const configure = this.id === 'next';
        $('#checking').toggleClass('hidden', configure);
        $('#installing').toggleClass('hidden', !configure);
        $(configure ? '#installing h2' : '#checking h2').trigger('focus');
        $('.install-steps li').removeAttr('aria-current').eq(configure ? 1 : 0).attr('aria-current', 'step');
    });

    $('#connection').on('change', function () {
        const sqlite = this.value === 'sqlite';
        $('#host, #port, #username, #password').prop('disabled', sqlite).parent().toggle(!sqlite);
        $('label[for=database]').text(sqlite ? '数据库路径' : '数据库名称');
        $('#database').prop('required', !sqlite);
        $('#database-hint').text(sqlite ? '留空使用默认路径，或指定应用数据库目录内以 .sqlite 结尾的文件。' : '请填写已创建的空数据库名称。');
    }).trigger('change');

    $('#install-form').on('submit', function (event) {
        event.preventDefault();
        const button = $('#install');
        if (button.prop('disabled')) {
            return;
        }
        button.prop('disabled', true).text('正在安装…');
        $('#back').prop('disabled', true);
        $('#response').html('').addClass('hidden');
        axios.post('{{ route('install') }}', $('#installing form').serialize()).then(response => {
            $('#response').addClass('hidden')
            if (response.data.status) {
                $('#installing').addClass('hidden');
                $('#success').removeClass('hidden').find('h2').trigger('focus');
                $('.install-steps li').removeAttr('aria-current').eq(2).attr('aria-current', 'step');
            } else {
                $('#response').text(response.data.message + ' ' + (response.data.data?.response || '')).removeClass('hidden');
            }
        }).catch(error => {
            $('#response').text(error.response?.data?.message || '安装请求失败，请检查连接后重试。').removeClass('hidden');
        }).finally(() => {
            button.prop('disabled', false).text('立即安装');
            $('#back').prop('disabled', false);
        });
    });
</script>
</body>
</html>

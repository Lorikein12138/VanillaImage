@section('title', '仪表盘')

<x-app-layout>
    <div class="dashboard-home">
        <div class="dashboard-heading">
            <h2>图库概览</h2>
            <div class="dashboard-actions">
                <a class="vi-button" href="{{ route('upload') }}"><i aria-hidden="true" class="fas fa-cloud-upload-alt"></i>上传</a>
                <a class="vi-button vi-button-secondary" href="{{ route('images') }}">打开图库</a>
            </div>
        </div>
        @if(\App\Utils::config(\App\Enums\ConfigKey::IsUserNeedVerify) && !$user->email_verified_at)
            <div class="vi-message vi-message-warning">
                账号尚未激活，请查收验证邮件。
                <form class="inline" action="{{ route('verification.send') }}" method="POST">
                    @csrf
                    <button type="submit" class="warning-link">重新发送验证邮件</button>
                </form>
                @if(session('status') === 'verification-link-sent')
                    <span role="status">已重新发送。</span>
                @endif
            </div>
        @endif
        <section class="vi-card dashboard-overview" aria-label="容量和图片统计">
            <dl class="dashboard-metrics">
                <div><dt>图片数量</dt><dd>{{ $user->image_num }} <small>张</small></dd></div>
                <div><dt>已用空间</dt><dd>{{ \App\Utils::formatSize($user->use_capacity * 1024) }}</dd></div>
                <div><dt>剩余空间</dt><dd>{{ \App\Utils::formatSize(max(0, $user->capacity - $user->use_capacity) * 1024) }}</dd></div>
                <div><dt>总容量</dt><dd>{{ \App\Utils::formatSize($user->capacity * 1024) }}</dd></div>
            </dl>
            @if($user->capacity > 0)
                <progress aria-label="储存使用量" max="{{ $user->capacity }}" value="{{ $user->use_capacity }}"></progress>
            @endif
        </section>
        <div class="dashboard-columns">
            <div>
                <section aria-labelledby="strategy-title">
                    <div class="dashboard-heading">
                        <h2 id="strategy-title">储存策略</h2>
                        <a href="{{ route('settings') }}#profile-uploads">上传偏好</a>
                    </div>
                    @forelse ($strategies as $strategy)
                        <div class="dashboard-strategy">
                            <strong>{{ $strategy->name }}</strong>
                            @if($strategy->id == $user->configs->get('default_strategy'))
                                <span class="vi-badge">默认</span>
                            @endif
                            @if($strategy->intro)<p>{{ $strategy->intro }}</p>@endif
                        </div>
                    @empty
                        <x-no-data message="暂无可用储存策略，请联系管理员。" />
                    @endforelse
                </section>
                <section aria-labelledby="identity-title">
                    <div class="dashboard-heading">
                        <h2 id="identity-title">账户资料</h2>
                        <a href="{{ route('settings') }}#profile-account">编辑资料</a>
                    </div>
                    <dl class="dashboard-list">
                        <div><dt>昵称</dt><dd>{{ $user->name }}</dd></div>
                        <div><dt>邮箱</dt><dd>{{ $user->email }}</dd></div>
                        <div><dt>注册时间</dt><dd>{{ $user->created_at }}</dd></div>
                        <div><dt>注册 IP</dt><dd>{{ $user->registered_ip }}</dd></div>
                    </dl>
                </section>
            </div>
            <section aria-labelledby="limits-title">
                <div class="dashboard-heading"><h2 id="limits-title">上传限制</h2></div>
                <dl class="dashboard-list">
                    <div><dt>角色组</dt><dd>{{ $user->group?->name ?? '系统默认组' }}</dd></div>
                    <div><dt>单张最大</dt><dd>{{ \App\Utils::formatSize($configs->get(\App\Enums\GroupConfigKey::MaximumFileSize) * 1024) }}</dd></div>
                    @foreach ([
                        '同时上传' => \App\Enums\GroupConfigKey::ConcurrentUploadNum,
                        '每分钟' => \App\Enums\GroupConfigKey::LimitPerMinute,
                        '每小时' => \App\Enums\GroupConfigKey::LimitPerHour,
                        '每天' => \App\Enums\GroupConfigKey::LimitPerDay,
                        '每周' => \App\Enums\GroupConfigKey::LimitPerWeek,
                        '每月' => \App\Enums\GroupConfigKey::LimitPerMonth,
                    ] as $label => $key)
                        <div><dt>{{ $label }}</dt><dd>{{ $configs->get($key) }} 张</dd></div>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>
</x-app-layout>

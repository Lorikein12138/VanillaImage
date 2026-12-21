@php
    $messages = [
        401 => ['需要登录', '登录后即可访问此页面。'],
        402 => ['需要先完成付款', '请返回首页后重试。'],
        403 => ['没有访问权限', '当前账户无法访问此页面。'],
        404 => ['找不到这个页面', '请检查链接是否正确，或返回首页。'],
        419 => ['页面已过期', '请重新打开页面后再提交。'],
        429 => ['请求过于频繁', '请稍等片刻后重试。'],
        500 => ['服务暂时出错', '请稍后重新访问。'],
        503 => ['服务暂不可用', '请稍后重新访问。'],
    ];
    [$title, $description] = $messages[$status] ?? ($status >= 500
        ? ['服务暂时出错', '请稍后重新访问。']
        : ['暂时无法打开页面', '请检查链接或返回首页。']);
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F7F4ED">
    <meta name="robots" content="noindex, follow">
    <title>{{ $status }} · {{ $title }}</title>
    @include('layouts.assets')
</head>
<body>
    <main class="auth-shell error-shell">
        <section class="auth-panel error-page">
            <p class="error-code">{{ $status }}</p>
            <h1>{{ $title }}</h1>
            <p>{{ $description }}</p>
            <div class="error-actions">
                @if($status === 401 || $status === 419)
                    <a class="vi-button" href="{{ url('/login') }}">重新登录</a>
                @endif
                <a class="vi-button {{ in_array($status, [401, 419]) ? 'vi-button-secondary' : '' }}" href="{{ url('/') }}">返回首页</a>
            </div>
        </section>
    </main>
</body>
</html>

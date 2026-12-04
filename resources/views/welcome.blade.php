@section('title', '上传图片')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/markdown-css/github-markdown-light.css') }}">
@endpush

<x-guest-layout>
    <header class="site-header">
        <div class="site-header-inner">
            @include('layouts.brand')
            <nav class="header-actions" aria-label="站点导航">
                @includeWhen($_is_notice, 'layouts.notice')
                @includeWhen($_group->strategies->isNotEmpty(), 'layouts.strategies')
                @auth
                    @include('layouts.user-nav')
                @else
                    <a href="{{ route('login') }}" class="header-button">登录</a>
                    @if(\App\Utils::config(\App\Enums\ConfigKey::IsEnableRegistration))
                        <a href="{{ route('register') }}" class="header-button header-button-accent">注册</a>
                    @endif
                @endauth
            </nav>
        </div>
    </header>
    <main class="guest-upload" id="main-content" tabindex="-1">
        <x-upload />
        @if($icp = \App\Utils::config(\App\Enums\ConfigKey::IcpNo))
            <footer class="site-footer">
                <a href="https://beian.miit.gov.cn/" target="_blank" rel="noreferrer">{{ $icp }}</a>
            </footer>
        @endif
    </main>
    @include('common.notice')
</x-guest-layout>

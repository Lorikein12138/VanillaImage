<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F7F4ED">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="keywords" content="{{ \App\Utils::config(\App\Enums\ConfigKey::SiteKeywords) }}">
    <meta name="description" content="{{ \App\Utils::config(\App\Enums\ConfigKey::SiteDescription) }}">
    <title>@yield('title') · {{ \App\Utils::config(\App\Enums\ConfigKey::AppName) }}</title>
    @include('layouts.assets')
</head>
<body @class(['workspace-page', 'workspace-page-gallery' => request()->routeIs('images'), 'workspace-page-mobile-nav' => request()->routeIs('dashboard', 'upload', 'images', 'settings')])>
    <div class="workspace-shell" x-data="viSidebar" x-cloak
         x-effect="if ($store.modal.isOpen('notice-modal')) closeDrawer(false)">
        <a class="skip-link" href="#main-content" :inert="drawerOpen">跳至主要内容</a>
        @include('layouts.sidebar')
        <div class="workspace-body" :inert="drawerOpen">
            @include('layouts.header')
            <main class="workspace-main {{ request()->routeIs('images') ? 'workspace-main-gallery' : '' }}" id="main-content" tabindex="-1">
                @unless(request()->routeIs('upload'))
                    <div class="workspace-heading {{ request()->routeIs('images') ? 'sr-only' : '' }}"><h1>@yield('title')</h1></div>
                @endunless
                {{ $slot }}
            </main>
            @if(request()->routeIs('dashboard', 'upload', 'images', 'settings'))
                <nav class="workspace-mobile-nav" aria-label="底部导航">
                    <a href="{{ route('upload') }}" @if(request()->routeIs('upload')) aria-current="page" @endif>
                        <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i><span>上传</span>
                    </a>
                    <a href="{{ route('images') }}" @if(request()->routeIs('images')) aria-current="page" @endif>
                        <i class="fas fa-images" aria-hidden="true"></i><span>图库</span>
                    </a>
                    <button type="button" aria-controls="workspace-navigation" :aria-expanded="drawerOpen.toString()" @click="openDrawer($el)">
                        <i class="fas fa-ellipsis-h" aria-hidden="true"></i><span>更多</span>
                    </button>
                </nav>
            @endif
        </div>
        <div class="workspace-shade" x-show="drawerOpen" x-transition.opacity aria-hidden="true"
             @click="closeDrawer()"></div>
    </div>
    @include('common.notice')
    @include('layouts.interface')
    <script src="{{ asset('js/app.js') }}?t=20220817"></script>
    <script>
        $('.switch input[type=checkbox]').on('change', function () {
            $(this).prev('input[type=hidden]').remove();
            if (!this.checked) {
                $('<input>', { type: 'hidden', name: this.name, value: '0' }).insertBefore(this);
            }
        }).trigger('change');
    </script>
    @if(file_exists(public_path('js/custom.js')))
        <script src="{{ asset('js/custom.js') }}"></script>
    @endif
    @stack('scripts')
</body>
</html>

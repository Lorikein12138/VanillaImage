<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F7F4ED">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="keywords" content="{{ \App\Utils::config(\App\Enums\ConfigKey::SiteKeywords) }}">
    @if(request()->routeIs('/'))
        @inject('seo', 'App\Services\Seo')
        @include('layouts.seo', [
            'seoTitle' => $seo->title(), 'seoDescription' => $seo->description(),
            'canonical' => $seo->homeIndexable() ? $seo->root() : null,
            'shareImage' => $seo->cover(),
            'structuredData' => ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $seo->name(), 'url' => $seo->root(), 'description' => $seo->description()],
        ])
    @else
        <meta name="description" content="{{ \App\Utils::config(\App\Enums\ConfigKey::SiteDescription) }}">
        <meta name="robots" content="noindex, follow">
        <title>@hasSection('title')@yield('title') · @endif{{ \App\Utils::config(\App\Enums\ConfigKey::AppName) }}</title>
    @endif
    @include('layouts.assets')
</head>
<body class="guest-page">
    <a class="skip-link" href="#main-content">跳至主要内容</a>
    {{ $slot }}
    @include('layouts.interface')
    <script src="{{ asset('js/app.js') }}?t=20220817"></script>
    @if(file_exists(public_path('js/custom.js')))
        <script src="{{ asset('js/custom.js') }}"></script>
    @endif
    @stack('scripts')
</body>
</html>

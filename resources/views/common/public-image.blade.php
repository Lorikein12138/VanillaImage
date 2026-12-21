<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.seo', [
        'seoTitle' => $image->filename.' · '.$seo->name(),
        'seoDescription' => $image->filename.'，'.$image->width.' × '.$image->height.' 像素',
        'canonical' => $seo->photoUrl($image), 'shareImage' => $source,
        'structuredData' => ['@context' => 'https://schema.org', '@type' => 'ImageObject', 'name' => $image->filename,
            'contentUrl' => $source, 'url' => $seo->photoUrl($image), 'width' => $image->width, 'height' => $image->height],
    ])
    @include('layouts.assets')
</head>
<body class="guest-page">
    <a class="skip-link" href="#main-content">跳至主要内容</a>
    <header class="site-header">
        <div class="site-header-inner">
            @include('layouts.brand')
        </div>
    </header>
    <main class="guest-upload" id="main-content" tabindex="-1">
        <article class="upload-workspace">
            <header class="upload-heading">
                <h1 class="break-all">{{ $image->filename }}</h1>
                <p>{{ $image->width }} × {{ $image->height }} 像素 · {{ strtoupper($image->extension) }}</p>
            </header>
            <div class="upload-panel text-center">
                <img class="max-w-full mx-auto" src="{{ $source }}" alt="{{ $image->filename }}">
                <div class="mt-4">
                    <a class="vi-button vi-button-secondary" href="{{ $source }}">查看原图</a>
                </div>
            </div>
        </article>
    </main>
</body>
</html>

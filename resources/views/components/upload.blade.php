@php
    $suffixes = $_group->configs->get(\App\Enums\GroupConfigKey::AcceptedFileSuffixes);
    $maxSize = $_group->configs->get(\App\Enums\GroupConfigKey::MaximumFileSize) * 1024;
    $concurrency = $_group->configs->get(\App\Enums\GroupConfigKey::ConcurrentUploadNum, 3);
@endphp
<section class="upload-workspace" aria-labelledby="upload-heading">
    <div class="upload-heading">
        <div>
            <h1 id="upload-heading">上传图片</h1>
            <p>{{ \App\Models\Image::query()->count() }} 张图片已托管</p>
        </div>
    </div>

    <div class="upload-panel">
        <input type="file" id="picker" name="file" hidden accept="{{ implode(',', array_map(fn ($ext) => '.'.$ext, $suffixes)) }}" multiple>
        <div id="picker-dnd" class="upload-drop">
            <span class="upload-icon" aria-hidden="true"><i class="fas fa-cloud-upload-alt"></i></span>
            <h2>拖放图片到这里</h2>
            <p>也可以粘贴剪贴板中的图片</p>
            <button class="vi-button" type="button" id="choose-images"><i class="fas fa-plus" aria-hidden="true"></i> 选择图片</button>
        </div>
        <div class="upload-limits">
            <span>支持 {{ implode('、', array_map('strtoupper', $suffixes)) }}</span>
            <span>单张最大 {{ \App\Utils::formatSize($maxSize) }} · 同时上传 {{ $concurrency }} 张</span>
        </div>
        <section id="upload-queue" class="upload-queue" aria-labelledby="upload-queue-title" hidden>
            <div class="upload-section-heading">
                <h2 id="upload-queue-title">上传队列 <span id="queue-count" aria-live="polite"></span></h2>
                <div class="upload-actions">
                    <button type="button" class="vi-button vi-button-secondary" id="clear">清空队列</button>
                    <button type="button" class="vi-button" id="upload-all">上传全部</button>
                </div>
            </div>
            <div id="upload-preview"></div>
        </section>
    </div>
    <p class="upload-warning"><i class="fas fa-info-circle" aria-hidden="true"></i> 请勿上传违反中国大陆和香港法律的图片，违者后果自负。</p>

    <section id="links-container" class="upload-panel upload-results" aria-labelledby="upload-results-title" hidden>
        <div class="upload-section-heading">
            <h2 id="upload-results-title">图片链接</h2>
            <div class="upload-actions">
                <button type="button" class="vi-button vi-button-secondary" id="clear-all">清除</button>
                <button type="button" class="vi-button" id="copy-all">复制全部</button>
            </div>
        </div>
        <div id="link-tabs" role="tablist" aria-label="链接格式">
            @foreach(['url' => 'URL', 'html' => 'HTML', 'bbcode' => 'BBCode', 'markdown' => 'Markdown', 'markdown_with_link' => 'Markdown（含链接）', 'thumbnail_url' => '缩略图链接'] as $format => $label)
                <button type="button" role="tab" id="link-tab-{{ $format }}" aria-controls="link-panel-{{ $format }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}"
                        data-tab-name="{{ $format }}">{{ $label }}</button>
            @endforeach
        </div>
        <div id="links">
            @foreach(['url', 'html', 'bbcode', 'markdown', 'markdown_with_link', 'thumbnail_url'] as $format)
                <div data-tab="{{ $format }}" id="link-panel-{{ $format }}" role="tabpanel"
                     aria-labelledby="link-tab-{{ $format }}" @if(!$loop->first) hidden @endif></div>
            @endforeach
        </div>
    </section>
</section>

<x-modal id="preview-modal" title="图片预览">
    <img class="upload-modal-image" alt="待上传图片">
</x-modal>

<template id="image-preview-tpl">
    <div class="upload-row">
        <button type="button" class="upload-thumbnail" data-operate="preview" aria-label="预览图片">
            <i class="fas fa-image" aria-hidden="true"></i><img alt="" hidden>
        </button>
        <div class="upload-row-info">
            <p class="upload-filename"></p>
            <p class="upload-file-meta"><span class="upload-size"></span> · <span class="upload-info" role="status">等待上传</span></p>
            <progress class="upload-progress" aria-label="上传进度" max="100" value="0" hidden></progress>
        </div>
        <div class="upload-actions">
            <button type="button" data-operate="upload" class="icon-button" aria-label="上传图片" title="上传"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
            <button type="button" data-operate="remove" class="icon-button" aria-label="移出队列" title="移出队列"><i class="fas fa-times" aria-hidden="true"></i></button>
        </div>
    </div>
</template>

@push('scripts')
    <script src="{{ asset('js/blueimp-file-upload/jquery.ui.widget.js') }}"></script>
    <script src="{{ asset('js/blueimp-file-upload/jquery.iframe-transport.js') }}"></script>
    <script src="{{ asset('js/blueimp-file-upload/jquery.fileupload.js') }}"></script>
    <script src="{{ asset('js/blueimp-load-image/load-image.all.min.js') }}"></script>
    <script src="{{ asset('js/clipboard/clipboard.min.js') }}"></script>
    <script src="{{ asset('js/upload-workspace.js') }}?v={{ filemtime(public_path('js/upload-workspace.js')) }}"></script>
    <script>
        initUploadWorkspace({
            url: @json(route('upload')),
            allowedSuffixes: @json($suffixes),
            maxSize: @json($maxSize),
            concurrency: @json($concurrency),
            uploadOnPaste: @json(Auth::check() && Auth::user()->configs->get(\App\Enums\UserConfigKey::PastedAction) == \App\Enums\PastedAction::Upload),
            clearUploaded: @json(Auth::check() && Auth::user()->configs->get(\App\Enums\UserConfigKey::IsAutoClearPreview)),
        });
    </script>
@endpush

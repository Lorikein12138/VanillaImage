@props(['embedded' => false])

@php
    $suffixes = $_group->configs->get(\App\Enums\GroupConfigKey::AcceptedFileSuffixes);
    $maxSize = $_group->configs->get(\App\Enums\GroupConfigKey::MaximumFileSize) * 1024;
    $concurrency = $_group->configs->get(\App\Enums\GroupConfigKey::ConcurrentUploadNum, 3);
    $id = $embedded ? 'library-upload' : 'standalone-upload';
    $formats = ['url' => '直链', 'html' => 'HTML', 'bbcode' => 'BBCode', 'markdown' => 'Markdown', 'markdown_with_link' => 'Markdown（含链接）', 'thumbnail_url' => '缩略图链接'];
@endphp

@if($embedded)
    <dialog id="{{ $id }}" class="upload-workflow-dialog" aria-labelledby="{{ $id }}-heading" data-upload-workspace="{{ $embedded ? 'embedded' : 'standalone' }}">
        <header class="upload-dialog-heading">
            <h2 id="{{ $id }}-heading" tabindex="-1">上传</h2>
            <button type="button" class="icon-button" data-upload-close aria-label="关闭上传" title="关闭"><i class="fas fa-times" aria-hidden="true"></i></button>
        </header>
@else
    <section id="{{ $id }}" class="upload-workspace" aria-labelledby="{{ $id }}-heading" data-upload-workspace="{{ $embedded ? 'embedded' : 'standalone' }}">
        <div class="upload-heading{{ request()->routeIs('/') ? ' upload-heading-home' : '' }}">
            @if(request()->routeIs('/'))
                <div class="upload-heading-intro">
                    <h1 id="{{ $id }}-heading">图片上传</h1>
                    <p>{{ app(\App\Services\Seo::class)->description() }}</p>
                </div>
            @else
                <h1 id="{{ $id }}-heading">上传</h1>
            @endif
            <p class="upload-heading-count">已托管 <span data-upload-total>{{ \App\Models\Image::query()->count() }}</span> 张图片</p>
        </div>
@endif
    <div class="upload-panel">
        <input type="file" data-upload-picker name="file" hidden accept="{{ implode(',', array_map(fn ($ext) => '.'.$ext, $suffixes)) }}" multiple>
        @if($embedded)
            <div data-upload-drop class="upload-drop">
                <button class="vi-button" type="button" data-upload-choose><i class="fas fa-plus" aria-hidden="true"></i> 选择图片</button>
                <p data-upload-drop-hint hidden>也可拖放图片到这里</p>
                <p data-upload-paste-hint hidden>支持粘贴剪贴板中的图片</p>
            </div>
        @else
            <button type="button" data-upload-drop data-upload-choose class="upload-drop"
                    aria-labelledby="{{ $id }}-choose-label" aria-describedby="{{ $id }}-hints">
                <span class="upload-illustration" aria-hidden="true">
                    <i class="fas fa-image"></i>
                    <i class="fas fa-arrow-up"></i>
                </span>
                <span class="upload-drop-title" data-upload-drop-hint hidden>拖放图片到这里</span>
                <span class="vi-button">
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    <span id="{{ $id }}-choose-label" data-upload-choose-label>选择图片</span>
                </span>
                <span class="upload-hints" id="{{ $id }}-hints">
                    <span data-upload-paste-hint hidden>或按 <kbd data-upload-modifier>Ctrl</kbd> <kbd>V</kbd> 粘贴图片</span>
                </span>
            </button>
        @endif
        <div class="upload-limits">
            <span>支持 {{ implode('、', array_map('strtoupper', $suffixes)) }}</span>
            <span>单张最大 {{ \App\Utils::formatSize($maxSize) }} · 同时上传 {{ $concurrency }} 张</span>
        </div>
        <p class="upload-feedback" data-upload-feedback role="status"></p>
        <section class="upload-queue" aria-labelledby="{{ $id }}-queue-title" data-upload-queue hidden>
            <div class="upload-section-heading">
                <h2 id="{{ $id }}-queue-title">上传队列 <span data-upload-count aria-live="polite"></span></h2>
                <div class="upload-actions">
                    <button type="button" class="vi-button vi-button-secondary" data-upload-clear>清空队列</button>
                    <button type="button" class="vi-button" data-upload-all>上传全部</button>
                </div>
            </div>
            <div data-upload-rows></div>
        </section>
    </div>
    <section class="upload-panel upload-results" aria-labelledby="{{ $id }}-results-title" data-upload-results hidden>
        <div class="upload-section-heading">
            <h2 id="{{ $id }}-results-title">图片链接</h2>
            <div class="upload-actions">
                <button type="button" class="vi-button vi-button-secondary" data-upload-clear-results>{{ $embedded ? '清除' : '清空链接' }}</button>
                <button type="button" class="vi-button" data-upload-copy="{{ $embedded ? 'url' : 'format' }}">复制全部直链</button>
            </div>
        </div>
        <p class="upload-feedback" data-upload-copy-feedback role="status"></p>
        <div class="upload-link-tabs" role="tablist" aria-label="链接格式">
            @foreach($formats as $format => $label)
                <button type="button" role="tab" id="{{ $id }}-tab-{{ $format }}" aria-controls="{{ $id }}-link-{{ $format }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}"
                        data-tab-name="{{ $format }}">{{ $label }}</button>
            @endforeach
        </div>
        @if($embedded)
            <button type="button" class="vi-button vi-button-secondary upload-format-copy" data-upload-copy="format" hidden>复制当前格式</button>
        @endif
        <div data-upload-links>
            @foreach($formats as $format => $label)
                <div data-tab="{{ $format }}" id="{{ $id }}-link-{{ $format }}" role="tabpanel"
                     aria-labelledby="{{ $id }}-tab-{{ $format }}" @if(!$loop->first) hidden @endif></div>
            @endforeach
        </div>
    </section>

    <dialog class="upload-preview-dialog" data-upload-preview-dialog aria-labelledby="{{ $id }}-preview-title">
        <header class="upload-dialog-heading">
            <h2 id="{{ $id }}-preview-title">图片预览</h2>
            <form method="dialog">
                <button type="submit" class="icon-button" aria-label="关闭预览" title="关闭"><i class="fas fa-times" aria-hidden="true"></i></button>
            </form>
        </header>
        <img class="upload-modal-image" alt="待上传图片">
    </dialog>

    <template data-upload-row-template>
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
                <button type="button" data-operate="upload" class="icon-button" aria-label="上传" title="上传"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
                <button type="button" data-operate="retry" class="vi-button vi-button-secondary" hidden>重试</button>
                <button type="button" data-upload-copy="item" class="icon-button" aria-label="复制直链" title="复制直链" hidden><i class="fas fa-copy" aria-hidden="true"></i></button>
                <button type="button" data-operate="remove" class="icon-button" aria-label="移出队列" title="移出队列"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
        </div>
    </template>
@if($embedded)
    </dialog>
@else
    </section>
@endif

@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/upload-workflow.css') }}?v={{ filemtime(public_path('css/upload-workflow.css')) }}">
    @endpush

    @push('scripts')
        <script src="{{ asset('js/blueimp-file-upload/jquery.ui.widget.js') }}"></script>
        <script src="{{ asset('js/blueimp-file-upload/jquery.iframe-transport.js') }}"></script>
        <script src="{{ asset('js/blueimp-file-upload/jquery.fileupload.js') }}"></script>
        <script src="{{ asset('js/blueimp-load-image/load-image.all.min.js') }}"></script>
        <script src="{{ asset('js/clipboard/clipboard.min.js') }}"></script>
        <script src="{{ asset('js/upload-workspace.js') }}?v={{ filemtime(public_path('js/upload-workspace.js')) }}"></script>
    @endpush
@endonce

@push('scripts')
    <script>
        initUploadWorkspace(document.getElementById(@json($id)), {
            url: @json(route('upload')),
            allowedSuffixes: @json($suffixes),
            maxSize: @json($maxSize),
            concurrency: @json($concurrency),
            uploadOnPaste: @json(Auth::check() && Auth::user()->configs->get(\App\Enums\UserConfigKey::PastedAction) == \App\Enums\PastedAction::Upload),
            clearUploaded: @json(Auth::check() && Auth::user()->configs->get(\App\Enums\UserConfigKey::IsAutoClearPreview)),
        });
    </script>
@endpush

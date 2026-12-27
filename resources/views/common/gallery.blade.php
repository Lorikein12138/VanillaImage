@section('title', '画廊')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gallery.css') }}?v={{ filemtime(public_path('css/gallery.css')) }}">
@endpush

<x-app-layout>
    <section class="public-gallery" aria-labelledby="gallery-heading">
        @if($images->isNotEmpty())
        <div class="gallery-intro">
            <h2 id="gallery-heading">最新公开图片</h2>
            <a href="{{ route('images') }}" class="header-button"><i class="fas fa-images" aria-hidden="true"></i>打开图库</a>
        </div>
        <div class="public-gallery-grid">
            @foreach($images as $image)
                <article class="public-gallery-card">
                    <button class="public-gallery-image" type="button" data-original="{{ $image->url }}" aria-haspopup="dialog">
                        <img src="{{ $image->thumb_url }}" alt="{{ $image->filename }}" loading="lazy">
                        <span class="sr-only">预览图片</span>
                        @if($image->extension === 'gif')
                            <span class="public-gallery-format" aria-hidden="true">GIF</span>
                        @endif
                    </button>
                    <div class="public-gallery-meta">
                    @if($image->user->url)
                        <a target="_blank" rel="noopener" href="{{ $image->user->url }}" class="public-gallery-author">
                            <x-avatar :url="$image->user->avatar" />
                            <span class="truncate">{{ $image->user->name }}</span>
                        </a>
                    @else
                        <div class="public-gallery-author">
                            <x-avatar :url="$image->user->avatar" />
                            <span class="truncate">{{ $image->user->name }}</span>
                        </div>
                    @endif
                        <a href="{{ $image->url }}" target="_blank" rel="noopener" class="icon-button" aria-label="在新标签页查看原图 {{ $image->filename }}" title="查看原图"><i class="fas fa-external-link-alt" aria-hidden="true"></i></a>
                    </div>
                </article>
            @endforeach
        </div>
        {{ $images->links() }}
        <dialog id="gallery-preview" aria-labelledby="gallery-preview-name">
            <header>
                <h2 id="gallery-preview-name"></h2>
                <button type="button" class="icon-button" aria-label="关闭预览" autofocus><i class="fas fa-times" aria-hidden="true"></i></button>
            </header>
            <div class="gallery-stage">
                <img alt="">
                <p role="status"></p>
            </div>
            <footer>
                <button type="button" data-step="-1" class="icon-button" aria-label="上一张"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
                <span aria-live="polite"></span>
                <button type="button" data-step="1" class="icon-button" aria-label="下一张"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
                <a target="_blank" rel="noopener" class="vi-button vi-button-secondary">查看原图</a>
            </footer>
        </dialog>
        @push('scripts')
            <script>
                (() => {
                    const dialog = document.getElementById('gallery-preview');
                    const images = [...document.querySelectorAll('.public-gallery-image')];
                    const preview = dialog.querySelector('img');
                    const status = dialog.querySelector('[role=status]');
                    let index;

                    function show(position) {
                        index = (position + images.length) % images.length;
                        const button = images[index];
                        const name = button.querySelector('img').alt;
                        dialog.querySelector('h2').textContent = name;
                        dialog.querySelector('footer span').textContent = (index + 1) + ' / ' + images.length;
                        dialog.querySelector('footer a').href = button.dataset.original;
                        status.textContent = '正在加载原图…';
                        preview.hidden = true;
                        preview.alt = name;
                        preview.src = button.dataset.original;
                    }

                    preview.onload = () => {
                        status.textContent = '';
                        preview.hidden = false;
                    };
                    preview.onerror = () => { status.textContent = '预览加载失败，可尝试打开原图。'; };
                    images.forEach((button, i) => button.addEventListener('click', () => {
                        show(i);
                        dialog.showModal();
                    }));
                    dialog.querySelectorAll('[data-step]').forEach(button => {
                        button.disabled = images.length === 1;
                        button.addEventListener('click', () => show(index + Number(button.dataset.step)));
                    });
                    dialog.querySelector('header button').addEventListener('click', () => dialog.close());
                    dialog.addEventListener('keydown', event => {
                        if (event.key === 'ArrowLeft') show(index - 1);
                        if (event.key === 'ArrowRight') show(index + 1);
                    });
                    dialog.addEventListener('close', () => preview.removeAttribute('src'));
                })();
            </script>
        @endpush
        @elseif($images->currentPage() > 1)
            <x-gallery-empty title="这一页没有图片" description="返回画廊首页，查看最新公开图片。">
                <a class="vi-button" href="{{ route('gallery') }}">返回首页</a>
            </x-gallery-empty>
        @else
            <x-gallery-empty title="还没有公开图片" description="在图库中将图片设为公开，就能在这里与大家分享。">
                <a class="vi-button" href="{{ route('images') }}"><i class="fas fa-images" aria-hidden="true"></i>打开图库</a>
            </x-gallery-empty>
        @endif
    </section>

</x-app-layout>

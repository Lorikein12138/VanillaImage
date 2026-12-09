@section('title', '画廊')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gallery.css') }}">
@endpush

<x-app-layout>
    <div>
        @if($images->isNotEmpty())
        <div class="public-gallery-grid">
            @foreach($images as $image)
                <article class="public-gallery-card">
                    <a class="public-gallery-image" target="_blank" rel="noopener" href="{{ $image->url }}">
                        <img src="{{ $image->thumb_url }}" alt="{{ $image->filename }}" loading="lazy">
                        <span class="sr-only">在新标签页查看原图</span>
                        @if($image->extension === 'gif')
                            <span class="public-gallery-format" aria-hidden="true">GIF</span>
                        @endif
                    </a>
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
                </article>
            @endforeach
        </div>
        {{ $images->links() }}
        @else
            <x-no-data message="暂无公开图片" />
        @endif
    </div>

</x-app-layout>

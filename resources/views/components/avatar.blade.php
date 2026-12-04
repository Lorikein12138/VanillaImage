@props(['url'])

<span class="vi-avatar" aria-hidden="true">
    <i class="fas fa-user"></i>
    @if($url)
        <img src="{{ $url }}" alt="" data-avatar>
    @endif
</span>

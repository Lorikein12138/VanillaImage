@props(['active' => false])

<a {{ $attributes }} @if($active) aria-current="page" @endif>
    {{ $icon }}
    <span>{{ $name }}</span>
</a>

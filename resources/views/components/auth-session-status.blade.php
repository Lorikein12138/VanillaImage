@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->class(['vi-message vi-message-success']) }}>
        {{ $status }}
    </div>
@endif

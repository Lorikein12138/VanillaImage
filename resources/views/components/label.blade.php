@props(['value' => null])

<label {{ $attributes->class(['vi-label']) }}>{{ $value ?? $slot }}</label>

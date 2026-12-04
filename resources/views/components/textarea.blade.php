@props(['disabled' => false])

<textarea @disabled($disabled) {{ $attributes->class(['vi-field']) }}>{{ $slot }}</textarea>

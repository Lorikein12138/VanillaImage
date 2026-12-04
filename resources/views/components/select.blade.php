@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->class(['vi-field']) }}>{{ $slot }}</select>

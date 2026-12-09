@props(['name'])

@error($name)
    <p id="{{ $name }}-error" class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
@enderror

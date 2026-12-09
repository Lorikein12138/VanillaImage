@props(['errors', 'exclude' => []])

@php($messages = collect($errors->messages())->except($exclude)->flatten())
@if ($messages->isNotEmpty())
    <div role="alert" {{ $attributes->class(['vi-message vi-message-error']) }}>
        <div class="font-medium text-red-600">
            {{ __('Whoops! Something went wrong.') }}
        </div>

        <ul class="mt-3 list-disc list-inside text-sm text-red-600">
            @foreach ($messages as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@props(['title' => '', 'description' => '', 'headingId' => 'gallery-heading'])

<div {{ $attributes->class('gallery-empty') }}>
    <svg class="gallery-empty-art" aria-hidden="true" viewBox="0 0 144 108" fill="none">
        <g stroke="var(--line)" stroke-width="1.5">
            <rect x="18" y="23" width="91" height="72" rx="8" fill="var(--subtle)" transform="rotate(-12 63 59)"/>
            <g transform="rotate(6 80 54)">
                <rect x="34" y="14" width="92" height="80" rx="8" fill="var(--surface)"/>
                <rect x="42" y="22" width="76" height="56" rx="4" fill="var(--selected)" stroke="none"/>
                <circle cx="99" cy="38" r="8" fill="var(--accent)" stroke="none"/>
                <path d="M42 63 64 42Q67 39 70 42L106 78H46Q42 78 42 74Z" fill="var(--accent)" opacity=".45" stroke="none"/>
                <path d="M67 78 93 54Q96 51 100 54L118 67V74Q118 78 114 78Z" fill="var(--accent)" stroke="none"/>
            </g>
        </g>
    </svg>
    <div role="status">
        <h2 id="{{ $headingId }}">{{ $title }}</h2>
        <p>{{ $description }}</p>
    </div>
    {{ $slot }}
</div>

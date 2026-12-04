@props(['title'])

<header class="site-header">
    <div class="site-header-inner">
        @include('layouts.brand')
    </div>
</header>
<main id="main-content" class="auth-shell" tabindex="-1">
    <section class="auth-panel" aria-labelledby="auth-heading">
        <h1 id="auth-heading">{{ $title }}</h1>
        {{ $slot }}
    </section>
</main>

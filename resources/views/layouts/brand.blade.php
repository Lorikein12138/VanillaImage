<a class="site-brand" href="{{ route('/') }}">
    <img class="site-brand-mark" src="{{ asset('favicon.ico') }}" width="34" height="34" alt="">
    <span>{{ \App\Utils::config(\App\Enums\ConfigKey::AppName) }}</span>
</a>

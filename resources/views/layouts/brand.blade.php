<a class="site-brand" href="{{ route('/') }}">
    <img class="site-brand-mark" src="{{ app(\App\Services\SiteBranding::class)->url('logo') }}" width="34" height="34" alt="">
    <span>{{ \App\Utils::config(\App\Enums\ConfigKey::AppName) }}</span>
</a>

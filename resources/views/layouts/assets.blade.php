<link rel="icon" href="{{ app(\App\Services\SiteBranding::class)->url('favicon') }}">
<link rel="stylesheet" href="{{ asset('css/fontawesome.css') }}">
@stack('styles')
<link rel="stylesheet" href="{{ asset('css/common.css') }}?t=20220817">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?t=20220817">
<link rel="stylesheet" href="{{ asset('css/vanillaimage.css') }}?v={{ filemtime(public_path('css/vanillaimage.css')) }}">

@section('title', '验证邮箱')

<x-guest-layout>
    <x-auth-card title="验证邮箱">
        <p>请打开发送到 <strong>{{ Auth::user()->email }}</strong> 的邮件，点击其中的验证链接。</p>
        @if (session('status') === 'verification-link-sent')
            <p class="vi-message vi-message-success mt-4" role="status">新的验证链接已发送，请查收。</p>
        @endif
        <form class="auth-actions" method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button>{{ __('Resend Verification Email') }}</x-button>
        </form>
        <form class="auth-links" method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="underline">{{ __('Log Out') }}</button>
        </form>
    </x-auth-card>
</x-guest-layout>

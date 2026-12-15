@section('title', '找回密码')

<x-guest-layout>
    <x-auth-card title="找回密码">

        <div class="mb-4 text-sm text-gray-600">
            输入账号邮箱，我们会发送密码重置链接。
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="mb-4" :status="session('status')" />

        <!-- Validation Errors -->
        <x-auth-validation-errors class="mb-4" :errors="$errors" :exclude="['email']" />

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <!-- Email Address -->
            <div>
                <x-label for="email" value="邮箱" />

                <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" autocomplete="email" required autofocus
                         :aria-invalid="$errors->has('email') ? 'true' : null" :aria-describedby="$errors->has('email') ? 'email-error' : null" />
                <x-field-error name="email" />
            </div>

            <div class="auth-actions">
                <x-button>发送重置链接</x-button>
                <div class="auth-links"><a href="{{ route('login') }}">返回登录</a></div>
            </div>
        </form>
    </x-auth-card>
</x-guest-layout>

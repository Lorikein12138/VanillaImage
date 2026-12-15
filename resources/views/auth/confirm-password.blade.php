@section('title', '确认密码')

<x-guest-layout>
    <x-auth-card title="确认密码">

        <div class="mb-4 text-sm text-gray-600">
            请先输入当前密码，验证通过后即可继续。
        </div>

        <!-- Validation Errors -->
        <x-auth-validation-errors class="mb-4" :errors="$errors" />

        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf

            <!-- Password -->
            <div>
                <x-label for="password" :value="__('Password')" />

                <x-input id="password" class="block mt-1 w-full"
                                type="password"
                                name="password"
                                required autocomplete="current-password" />
            </div>

            <div class="auth-actions">
                <x-button>{{ __('Confirm') }}</x-button>
                <div class="auth-links"><a href="{{ route('dashboard') }}">返回仪表盘</a></div>
            </div>
        </form>
    </x-auth-card>
</x-guest-layout>

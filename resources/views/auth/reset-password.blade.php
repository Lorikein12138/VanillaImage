@section('title', '重置密码')

<x-guest-layout>
    <x-auth-card title="重置密码">

        <!-- Validation Errors -->
        <x-auth-validation-errors class="mb-4" :errors="$errors" :exclude="['email', 'password', 'password_confirmation']" />

        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <!-- Password Reset Token -->
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <!-- Email Address -->
            <div>
                <x-label for="email" :value="__('Email')" />

                <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $request->email)" autocomplete="username" required autofocus
                         :aria-invalid="$errors->has('email') ? 'true' : null" :aria-describedby="$errors->has('email') ? 'email-error' : null" />
                <x-field-error name="email" />
            </div>

            <!-- Password -->
            <div class="mt-4">
                <x-label for="password" :value="__('Password')" />

                <x-input id="password" class="block mt-1 w-full" type="password" name="password" autocomplete="new-password" required
                         :aria-invalid="$errors->has('password') ? 'true' : null" :aria-describedby="$errors->has('password') ? 'password-error' : null" />
                <x-field-error name="password" />
            </div>

            <!-- Confirm Password -->
            <div class="mt-4">
                <x-label for="password_confirmation" :value="__('Confirm Password')" />

                <x-input id="password_confirmation" class="block mt-1 w-full"
                                    type="password"
                                    name="password_confirmation" autocomplete="new-password" required
                                    :aria-invalid="$errors->has('password_confirmation') ? 'true' : null"
                                    :aria-describedby="$errors->has('password_confirmation') ? 'password_confirmation-error' : null" />
                <x-field-error name="password_confirmation" />
            </div>

            <div class="flex items-center justify-end mt-4">
                <x-button>
                    {{ __('Reset Password') }}
                </x-button>
            </div>
        </form>
    </x-auth-card>
</x-guest-layout>

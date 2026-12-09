@section('title', '创建账号')

<x-guest-layout>
    <x-auth-card title="创建账号">

        <!-- Validation Errors -->
        <x-auth-validation-errors class="mb-4" :errors="$errors" :exclude="['name', 'email', 'password', 'password_confirmation']" />

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <!-- Name -->
            <div>
                <x-label for="name" :value="__('Name')" />

                <x-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" autocomplete="nickname" required autofocus
                         :aria-invalid="$errors->has('name') ? 'true' : null" :aria-describedby="$errors->has('name') ? 'name-error' : null" />
                <x-field-error name="name" />
            </div>

            <!-- Email Address -->
            <div class="mt-4">
                <x-label for="email" :value="__('Email')" />

                <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" autocomplete="email" required
                         :aria-invalid="$errors->has('email') ? 'true' : null" :aria-describedby="$errors->has('email') ? 'email-error' : null" />
                <x-field-error name="email" />
            </div>

            <!-- Password -->
            <div class="mt-4">
                <x-label for="password" :value="__('Password')" />

                <x-input id="password" class="block mt-1 w-full"
                                type="password"
                                name="password"
                                required autocomplete="new-password"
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
                <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('login') }}">
                    {{ __('Already registered?') }}
                </a>

                <x-button class="ml-4">
                    {{ __('Register') }}
                </x-button>
            </div>
        </form>
    </x-auth-card>
</x-guest-layout>

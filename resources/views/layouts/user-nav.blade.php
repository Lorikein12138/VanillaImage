<!-- Profile dropdown -->
<x-dropdown>
    <x-slot name="trigger">
        <button type="button" class="header-button" aria-labelledby="account-menu-label account-menu-name">
            <x-avatar :url="Auth::user()->avatar" /><span id="account-menu-label" class="sr-only">账户菜单</span>
            <span class="header-button-label" id="account-menu-name">{{ Auth::user()->name }}</span>
        </button>
    </x-slot>

    <x-slot name="content">
        <p class="vi-dropdown-caption" data-account-name>{{ Auth::user()->name }}</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-dropdown-link href="{{ route('images') }}">图库</x-dropdown-link>
            <x-dropdown-link href="{{ route('dashboard') }}">仪表盘</x-dropdown-link>
            <x-dropdown-link href="{{ route('settings') }}">设置</x-dropdown-link>
            <button type="submit" class="vi-dropdown-link account-logout">{{ __('Log Out') }}</button>
        </form>
    </x-slot>
</x-dropdown>

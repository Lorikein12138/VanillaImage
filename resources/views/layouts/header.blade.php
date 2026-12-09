<header class="workspace-header">
    <div class="workspace-header-title">
        <button class="icon-button workspace-menu-toggle" type="button" aria-label="打开导航"
                aria-controls="workspace-navigation" :aria-expanded="drawerOpen.toString()"
                x-ref="sidebarToggle" @click="openDrawer()">
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>
        <span id="header-title">@yield('title', \App\Utils::config(\App\Enums\ConfigKey::AppName))</span>
    </div>
    <div class="header-actions">
        @yield('gallery-header-actions')
        @includeWhen($_is_notice, 'layouts.notice')
        @includeWhen($_group->strategies->isNotEmpty(), 'layouts.strategies')
        @include('layouts.user-nav')
    </div>
</header>

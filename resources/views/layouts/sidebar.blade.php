<aside class="workspace-sidebar" id="workspace-navigation" x-ref="sidebar"
       :class="{ 'is-open': drawerOpen }" :inert="mobile && !drawerOpen"
       :role="drawerOpen ? 'dialog' : null" :aria-modal="drawerOpen ? 'true' : null"
       :aria-label="drawerOpen ? '工作台导航' : null" @keydown="handleDrawerKey($event)">
    <div class="workspace-sidebar-brand">
        @include('layouts.brand')
        <button type="button" x-ref="sidebarClose" class="icon-button workspace-sidebar-close" aria-label="关闭导航"
                @click="closeDrawer()"><i aria-hidden="true" class="fas fa-times"></i></button>
    </div>
    <div class="workspace-sidebar-content">
        <nav aria-label="工作台导航">
            <div class="flex flex-col space-y-3 mb-5">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-tachometer-alt"></i></x-slot>
                    <x-slot name="name">仪表盘</x-slot>
                </x-nav-link>
            </div>
            <div class="flex flex-col space-y-2 mb-5">
                <p class="nav-group-label">我的</p>
                <x-nav-link :href="route('upload')" :active="request()->routeIs('upload')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-cloud-upload-alt"></i></x-slot>
                    <x-slot name="name">上传图片</x-slot>
                </x-nav-link>
                <x-nav-link :href="route('images')" :active="request()->routeIs('images')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-images"></i></x-slot>
                    <x-slot name="name">我的图片</x-slot>
                </x-nav-link>
                <x-nav-link :href="route('settings')" :active="request()->routeIs('settings')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-user-cog"></i></x-slot>
                    <x-slot name="name">设置</x-slot>
                </x-nav-link>
            </div>
            @if(\App\Utils::config(\App\Enums\ConfigKey::IsEnableGallery) || \App\Utils::config(\App\Enums\ConfigKey::IsEnableApi))
            <div class="flex flex-col space-y-2 mb-5">
                <p class="nav-group-label">公共</p>
                @if(\App\Utils::config(\App\Enums\ConfigKey::IsEnableGallery))
                <x-nav-link :href="route('gallery')" :active="request()->routeIs('gallery')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-chalkboard"></i></x-slot>
                    <x-slot name="name">画廊</x-slot>
                </x-nav-link>
                @endif
                @if(\App\Utils::config(\App\Enums\ConfigKey::IsEnableApi))
                <x-nav-link :href="route('api')" :active="request()->routeIs('api')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-link"></i></x-slot>
                    <x-slot name="name">接口</x-slot>
                </x-nav-link>
                @endif
            </div>
            @endif
            @if(Auth::user()->is_adminer)
            <div class="flex flex-col space-y-2 mb-5">
                <p class="nav-group-label">系统</p>
                <x-nav-link :href="route('admin.console')" :active="request()->is('admin/console*')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-terminal"></i></x-slot>
                    <x-slot name="name">控制台</x-slot>
                </x-nav-link>
                <x-nav-link :href="route('admin.groups')" :active="request()->is('admin/groups*')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-users"></i></x-slot>
                    <x-slot name="name">角色组</x-slot>
                </x-nav-link>
                <x-nav-link :href="route('admin.users')" :active="request()->is('admin/users*')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-users-cog"></i></x-slot>
                    <x-slot name="name">用户管理</x-slot>
                </x-nav-link>
                <x-nav-link :href="route('admin.images')" :active="request()->is('admin/images*')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-images"></i></x-slot>
                    <x-slot name="name">图片管理</x-slot>
                </x-nav-link>
                <x-nav-link :href="route('admin.strategies')" :active="request()->is('admin/strategies*')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-hdd"></i></x-slot>
                    <x-slot name="name">储存策略</x-slot>
                </x-nav-link>
                <x-nav-link :href="route('admin.settings')" :active="request()->is('admin/settings*')">
                    <x-slot name="icon"><i aria-hidden="true" class="fas fa-cogs"></i></x-slot>
                    <x-slot name="name">系统设置</x-slot>
                </x-nav-link>
            </div>
            @endif
        </nav>

        <div id="capacity-progress" class="flex flex-col space-y-2 mb-5 px-5 w-full mt-10">
            <p class="text-gray-700 text-sm">容量使用</p>
            <progress aria-label="使用容量" class="w-full h-1.5" value="{{ Auth::user()->use_capacity }}" max="{{ Auth::user()->capacity }}"></progress>
            <p class="text-gray-700 text-sm truncate">
                <span class="used">{{ \App\Utils::formatSize(Auth::user()->use_capacity * 1024) }}</span>
                /
                <span class="total">{{ \App\Utils::formatSize(Auth::user()->capacity * 1024) }}</span>
            </p>
        </div>
    </div>
</aside>

@push('scripts')
    <script>
        let $progress = $('#capacity-progress progress');
        let value = $progress.attr('value') / $progress.attr('max') * 100;
        let str = 'green';
        if (value > 90) {
            str = 'red';
        } else if (value > 70) {
            str = 'orange';
        } else if (value > 60) {
            str = 'yellow';
        } else if (value > 40) {
            str = 'yellowgreen';
        }
        $progress.addClass(str)
    </script>
@endpush

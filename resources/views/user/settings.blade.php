@section('title', '设置')

<x-app-layout>
    <form id="profile-settings-form" action="{{ route('settings.update') }}" method="POST">
        @csrf
        <nav class="profile-nav" aria-label="设置分区">
            <a href="#profile-account">账户资料</a>
            <a href="#profile-uploads">上传偏好</a>
            <a href="#profile-security">账号安全</a>
        </nav>
        <div class="profile-sections">
            <section id="profile-account" aria-labelledby="account-heading">
                <h2 id="account-heading" tabindex="-1">账户资料</h2>
                @php($customAvatar = app(\App\Services\UserAvatar::class)->url(Auth::user()))
                <div class="profile-avatar" role="group" aria-label="账户头像" data-endpoint="{{ route('settings.avatar.save') }}">
                    <x-avatar :url="$customAvatar ?? Auth::user()->avatar" />
                    <div>
                        <input id="avatar-file" type="file" hidden accept="image/jpeg,image/png,image/webp">
                        <div class="profile-avatar-actions">
                            <button type="button" id="avatar-choose" class="vi-button vi-button-secondary" aria-describedby="avatar-hint">
                                <i class="fas fa-camera" aria-hidden="true"></i>更换头像
                            </button>
                            <button type="button" id="avatar-save" class="vi-button" hidden>保存头像</button>
                            <button type="button" id="avatar-cancel" class="header-button" hidden>取消</button>
                            <button type="button" id="avatar-reset" class="header-button" @if(!$customAvatar) hidden @endif>恢复默认头像</button>
                        </div>
                        <p id="avatar-hint">JPG、PNG 或 WebP 静态图片，最大 2 MB，居中裁剪为正方形。</p>
                        <p id="avatar-feedback" role="status"></p>
                    </div>
                </div>
                <div class="profile-grid">
                    <div class="profile-field">
                        <label for="email" class="block text-sm font-medium text-gray-700">邮箱</label>
                        <x-input type="text" id="email" autocomplete="email" value="{{ Auth::user()->email }}" disabled readonly/>
                    </div>
                    <div class="profile-field">
                        <label for="name" class="block text-sm font-medium text-gray-700">昵称</label>
                        <x-input type="text" name="name" id="name" autocomplete="nickname" required minlength="2" maxlength="20" value="{{ Auth::user()->name }}"/>
                    </div>
                    <div class="profile-field profile-wide">
                        <label for="url" class="block text-sm font-medium text-gray-700">个人主页</label>
                        <x-input type="url" name="url" id="url" autocomplete="url" value="{{ Auth::user()->url }}" placeholder="个人主页地址，http(s)://"/>
                    </div>
                </div>
            </section>
            <section id="profile-uploads" aria-labelledby="uploads-heading">
                <h2 id="uploads-heading" tabindex="-1">上传偏好</h2>
                <div class="profile-grid">
                    <div class="profile-field">
                        <label for="default_strategy" class="block text-sm font-medium text-gray-700">默认上传策略</label>
                        <x-select id="default_strategy" name="configs[default_strategy]">
                            @if(Auth::user()->group)
                                <option value="0">未选择</option>
                                @foreach(Auth::user()->group->strategies as $strategy)
                                    <option value="{{ $strategy->id }}" @selected(Auth::user()->configs->get('default_strategy') == $strategy->id)>{{ $strategy->name }}</option>
                                @endforeach
                            @else
                                <option value="0">系统默认</option>
                            @endif
                        </x-select>
                    </div>
                    <div class="profile-field">
                        <label for="default_album" class="block text-sm font-medium text-gray-700">默认上传相册</label>
                        <x-select id="default_album" name="configs[default_album]">
                            @if(Auth::user()->albums->isNotEmpty())
                                <option value="0">未选择</option>
                                @foreach(Auth::user()->albums as $album)
                                    <option value="{{ $album->id }}" @selected(Auth::user()->configs->get('default_album') == $album->id)>{{ $album->name }}</option>
                                @endforeach
                            @else
                                <option value="0">没有可用相册</option>
                            @endif
                        </x-select>
                    </div>
                </div>
                <x-fieldset title="上传成功后" faq="仅清除队列预览，保留可复制的图片链接。">
                    <x-fieldset-radio id="is_auto_clear_preview_yes" name="configs[is_auto_clear_preview]" value="1" :checked="Auth::user()->configs->get('is_auto_clear_preview')">清除预览</x-fieldset-radio>
                    <x-fieldset-radio id="is_auto_clear_preview_no" name="configs[is_auto_clear_preview]" value="0" :checked="! Auth::user()->configs->get('is_auto_clear_preview')">保留预览</x-fieldset-radio>
                </x-fieldset>
                <x-fieldset title="粘贴图片后">
                    <x-fieldset-radio id="pasted_action_upload" name="configs[pasted_action]" value="{{ \App\Enums\PastedAction::Upload }}" :checked="Auth::user()->configs->get('pasted_action') == \App\Enums\PastedAction::Upload">直接上传</x-fieldset-radio>
                    <x-fieldset-radio id="pasted_action_waiting" name="configs[pasted_action]" value="{{ \App\Enums\PastedAction::Waiting }}" :checked="Auth::user()->configs->get('pasted_action') == \App\Enums\PastedAction::Waiting">等待上传</x-fieldset-radio>
                </x-fieldset>
                <x-fieldset title="图片默认权限" faq="公开图片会出现在画廊，可在图库中单独修改权限。">
                    <x-fieldset-radio id="default_permission_private" name="configs[default_permission]" value="{{ \App\Enums\ImagePermission::Private }}" :checked="Auth::user()->configs->get('default_permission') == \App\Enums\ImagePermission::Private">私有</x-fieldset-radio>
                    <x-fieldset-radio id="default_permission_public" name="configs[default_permission]" value="{{ \App\Enums\ImagePermission::Public }}" :checked="Auth::user()->configs->get('default_permission') == \App\Enums\ImagePermission::Public">公开</x-fieldset-radio>
                </x-fieldset>
            </section>
            <section id="profile-security" aria-labelledby="security-heading">
                <h2 id="security-heading" tabindex="-1">账号安全</h2>
                <x-label for="password" value="新密码" />
                <x-input type="password" name="password" id="password" minlength="6" maxlength="32"
                         autocomplete="new-password" aria-describedby="password-hint" />
                <p id="password-hint">6 至 32 个字符。保留当前密码请留空。</p>
            </section>
            <div class="profile-save">
                <p id="profile-settings-feedback" role="status"></p>
                <x-button id="profile-settings-submit">保存设置</x-button>
            </div>
        </div>
    </form>

    @push('scripts')
        <script src="{{ asset('js/user-avatar.js') }}?v={{ filemtime(public_path('js/user-avatar.js')) }}"></script>
        <script>
            const profileForm = document.getElementById('profile-settings-form');
            const profileFeedback = document.getElementById('profile-settings-feedback');
            const profileSubmit = document.getElementById('profile-settings-submit');
            profileForm.addEventListener('input', event => {
                if (event.target.closest('.profile-avatar')) return;
                profileFeedback.classList.remove('text-red-500');
                profileFeedback.textContent = '有尚未保存的更改';
            });
            profileForm.addEventListener('submit', async event => {
                event.preventDefault();
                if (profileSubmit.disabled) return;
                const values = $(profileForm).serialize();
                profileSubmit.disabled = true;
                profileFeedback.classList.remove('text-red-500');
                profileFeedback.textContent = '保存中…';
                try {
                    const { data } = await axios.put(profileForm.action, values);
                    if (!data.status) {
                        profileFeedback.classList.add('text-red-500');
                        profileFeedback.textContent = data.message;
                        return;
                    }
                    if (values === $(profileForm).serialize()) {
                        profileForm.elements.password.value = '';
                        document.dispatchEvent(new Event('profile-saved'));
                        profileFeedback.textContent = data.message;
                        $('#account-menu-name, .vi-dropdown-caption[data-account-name]').text(profileForm.elements.name.value);
                    }
                } catch (error) {
                    profileFeedback.classList.add('text-red-500');
                    profileFeedback.textContent = error.response?.data?.message || '保存失败，请重试。';
                } finally {
                    profileSubmit.disabled = false;
                }
            });
        </script>
    @endpush
</x-app-layout>

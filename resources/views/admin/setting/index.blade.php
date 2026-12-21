@section('title', '系统设置')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/markdown-css/github-markdown-light.css') }}">
@endpush

@include('admin.workspace')

<x-app-layout>
    <div class="admin-workspace admin-setting">
        <nav class="admin-sections" aria-label="系统设置分区">
            <a href="#site-general">站点信息</a>
            <a href="#site-branding">网站标识</a>
            <a href="#site-seo">SEO</a>
            <a href="#site-controls">访问控制</a>
            <a href="#site-users">新用户</a>
            <a href="#site-mail">邮件配置</a>
            <a href="#site-update">容器更新</a>
        </nav>
        <h2 class="section-title" tabindex="-1" id="site-general">站点信息</h2>
        <form method="post" data-system-settings data-admin-method="put" action="{{ route('admin.settings.save') }}">
            <div class="relative p-4 rounded-md bg-white mb-8 space-y-4 shadow-custom">
                <div>
                    <label for="app_name" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>应用名称</label>
                    <x-input type="text" name="app_name" id="app_name" value="{{ $configs->get('app_name') }}" placeholder="请输入应用名称"/>
                </div>
                <div>
                    <label for="icp_no" class="block text-sm font-medium text-gray-700">备案号</label>
                    <x-input type="text" name="icp_no" id="icp_no" value="{{ $configs->get('icp_no') }}" placeholder="请输入备案号"/>
                </div>
                <div>
                    <label for="site_notice" class="block text-sm font-medium text-gray-700">网站公告</label>
                    <x-textarea type="text" name="site_notice" id="site_notice" placeholder="首页弹出公告，支持 Markdown，不设置请留空。" rows="7">{{ $configs->get('site_notice') }}</x-textarea>
                </div>

                <div class="text-right">
                    <x-button type="submit">保存更改</x-button>
                </div>
            </div>
        </form>

        @inject('branding', 'App\Services\SiteBranding')
        <h2 class="section-title" tabindex="-1" id="site-branding">网站标识</h2>
        <div class="p-4 rounded-md bg-white mb-8 shadow-custom space-y-4">
            @if(session('branding-status'))
                <p class="vi-message vi-message-success" role="status">{{ session('branding-status') }}</p>
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                @foreach(['logo' => '网站 Logo', 'favicon' => '浏览器图标（Favicon）'] as $kind => $label)
                    @php($current = $branding->url($kind))
                    <section class="min-w-0 space-y-3" aria-labelledby="branding-{{ $kind }}-title">
                        <div class="flex items-center space-x-3">
                            <img class="site-brand-mark" src="{{ $current }}" width="34" height="34" alt="" hidden>
                            <h3 class="font-semibold" id="branding-{{ $kind }}-title">{{ $label }}</h3>
                        </div>
                        <form action="{{ route('admin.settings.branding.save', $kind) }}" method="post" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <div class="admin-file">
                                <label class="vi-button vi-button-secondary" for="branding-{{ $kind }}">
                                    选择文件<span class="sr-only">（{{ $label }}）</span>
                                    <input type="file" id="branding-{{ $kind }}" name="image" required
                                           accept="image/png,image/jpeg,image/webp{{ $kind === 'favicon' ? ',.ico' : '' }}"
                                           aria-describedby="branding-{{ $kind }}-hint{{ $errors->getBag($kind)->has('image') ? ' branding-'.$kind.'-error' : '' }}">
                                </label>
                                <span role="status">未选择文件</span>
                            </div>
                            <p class="text-sm text-gray-600" id="branding-{{ $kind }}-hint">
                                PNG、JPEG、WebP{{ $kind === 'favicon' ? ' 或 ICO' : '' }}，最大 512 KB，宽高均不超过 2048 像素。
                            </p>
                            @error('image', $kind)
                                <p class="text-sm text-red-700" id="branding-{{ $kind }}-error" role="alert">{{ $message }}</p>
                            @enderror
                            <x-button type="submit">上传{{ $kind === 'logo' ? ' Logo' : '图标' }}</x-button>
                        </form>
                        @if($current !== asset('favicon.ico'))
                            <form action="{{ route('admin.settings.branding.reset', $kind) }}" method="post" data-reset-brand="{{ $label }}">
                                @csrf
                                @method('DELETE')
                                <button class="vi-button vi-button-secondary" type="submit">恢复默认{{ $kind === 'logo' ? ' Logo' : '图标' }}</button>
                            </form>
                        @endif
                    </section>
                @endforeach
            </div>
        </div>

        <h2 class="section-title" tabindex="-1" id="site-seo">SEO</h2>
        <div class="p-4 rounded-md bg-white mb-8 shadow-custom space-y-4">
            <form method="post" data-system-settings data-admin-method="put" action="{{ route('admin.settings.seo') }}" class="space-y-4">
                <div>
                    <label for="seo_title" class="block text-sm font-medium text-gray-700">首页 SEO 标题</label>
                    <x-input name="seo_title" id="seo_title" value="{{ $configs->get('seo_title') }}" maxlength="255" placeholder="默认使用应用名称" />
                </div>
                <div>
                    <label for="site_keywords" class="block text-sm font-medium text-gray-700">网站关键字</label>
                    <x-textarea name="site_keywords" id="site_keywords" placeholder="请输入网站关键字">{{ $configs->get('site_keywords') }}</x-textarea>
                </div>
                <div>
                    <label for="site_description" class="block text-sm font-medium text-gray-700">网站描述</label>
                    <x-textarea name="site_description" id="site_description" placeholder="请输入网站描述">{{ $configs->get('site_description') }}</x-textarea>
                </div>
                <div>
                    <label for="seo_canonical_url" class="block text-sm font-medium text-gray-700">规范站点网址</label>
                    <x-input name="seo_canonical_url" id="seo_canonical_url" type="url" value="{{ $configs->get('seo_canonical_url') }}" maxlength="2048" placeholder="{{ config('app.url') }}" />
                    <p class="text-sm text-gray-600">使用可访问本站且与部署环境 APP_URL 主机一致的 HTTP 或 HTTPS 站点根网址。留空时使用 APP_URL。</p>
                </div>
                <x-fieldset title="公开图片收录" faq="开启后，画廊中的健康公开图片会提供匿名详情页并进入站点地图。需同时开启画廊。第三方存储和应用外静态服务的图片响应头由对应服务控制。">
                    <x-switch name="seo_index_images" aria-label="公开图片收录" value="1" :checked="(bool) $configs->get('seo_index_images', false)" />
                </x-fieldset>
                <div class="text-right">
                    <x-button type="submit">保存更改</x-button>
                </div>
            </form>
            <section class="space-y-3" aria-labelledby="seo-cover-title">
                <h3 class="font-semibold" id="seo-cover-title">分享封面</h3>
                @if(session('seo-cover-status'))
                    <p class="vi-message vi-message-success" role="status">{{ session('seo-cover-status') }}</p>
                @endif
                @php($hasCover = $branding->read('share-cover') !== null)
                <img class="max-w-full" width="240" @if($hasCover) src="{{ $branding->url('share-cover') }}" @endif alt="当前分享封面" hidden>
                <form action="{{ route('admin.settings.branding.save', 'share-cover') }}" method="post" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="admin-file">
                        <label class="vi-button vi-button-secondary" for="seo-cover-image">
                            选择文件<span class="sr-only">（分享封面）</span>
                            <input type="file" id="seo-cover-image" name="image" required accept="image/png,image/jpeg,image/webp"
                                   aria-describedby="seo-cover-hint{{ $errors->getBag('share-cover')->has('image') ? ' seo-cover-error' : '' }}">
                        </label>
                        <span role="status">未选择文件</span>
                    </div>
                    <p class="text-sm text-gray-600" id="seo-cover-hint">PNG、JPEG、WebP，最大 512 KB，宽高均不超过 2048 像素。未设置时使用自定义 Logo。</p>
                    @error('image', 'share-cover')
                        <p class="text-sm text-red-700" id="seo-cover-error" role="alert">{{ $message }}</p>
                    @enderror
                    <x-button type="submit">上传分享封面</x-button>
                </form>
                @if($hasCover)
                    <form action="{{ route('admin.settings.branding.reset', 'share-cover') }}" method="post" data-reset-brand="分享封面">
                        @csrf
                        @method('DELETE')
                        <button class="vi-button vi-button-secondary" type="submit">恢复默认分享封面</button>
                    </form>
                @endif
            </section>
        </div>

        <h2 class="section-title" tabindex="-1" id="site-controls">访问控制</h2>
        <form method="post" data-system-settings data-admin-method="put" action="{{ route('admin.settings.save') }}">
            <div class="relative p-4 rounded-md bg-white mb-8 space-y-4 shadow-custom">
                <x-fieldset title="是否启用注册" faq="启用或关闭系统注册功能">
                    <x-switch name="is_enable_registration" aria-label="启用注册" value="1" :checked="(bool) $configs->get('is_enable_registration')" />
                </x-fieldset>
                <x-fieldset title="是否启用画廊" faq="启用或关闭画廊功能，画廊只有已登录的用户可见，画廊中的图片均为所有用户公开的图片。">
                    <x-switch name="is_enable_gallery" aria-label="启用画廊" value="1" :checked="(bool) $configs->get('is_enable_gallery')" />
                </x-fieldset>
                <x-fieldset title="是否启用接口" faq="启用或关闭接口功能，关闭后将无法通过接口上传图片、管理图片等操作。">
                    <x-switch name="is_enable_api" aria-label="启用接口" value="1" :checked="(bool) $configs->get('is_enable_api')" />
                </x-fieldset>
                <x-fieldset title="是否允许游客上传" faq="启用或关闭游客上传功能，游客上传受「系统默认组」控制。">
                    <x-switch name="is_allow_guest_upload" aria-label="允许游客上传" value="1" :checked="(bool) $configs->get('is_allow_guest_upload')" />
                </x-fieldset>
                <x-fieldset title="账号验证" faq="是否强制用户验证邮箱，开启后用户必须经过验证邮箱后才能上传图片，请确保邮件配置正常。">
                    <x-switch name="is_user_need_verify" aria-label="要求验证邮箱" value="1" :checked="(bool) $configs->get('is_user_need_verify')" />
                </x-fieldset>
                <div class="text-right">
                    <x-button type="submit">保存更改</x-button>
                </div>
            </div>
        </form>

        <h2 class="section-title" tabindex="-1" id="site-users">新用户</h2>
        <form method="post" data-system-settings data-admin-method="put" action="{{ route('admin.settings.save') }}">
            <div class="relative p-4 rounded-md bg-white mb-8 space-y-4 shadow-custom">
                <div>
                    <label for="user_initial_capacity" class="block text-sm font-medium text-gray-700">用户初始容量(kb)</label>
                    <x-input type="number" name="user_initial_capacity" id="user_initial_capacity" step="0.01" value="{{ $configs->get('user_initial_capacity') }}" placeholder="请输入用户初始容量(kb)"/>
                </div>

                <div class="text-right">
                    <x-button type="submit">保存更改</x-button>
                </div>
            </div>
        </form>

        <h2 class="section-title" tabindex="-1" id="site-mail">邮件配置</h2>
        <div class="relative p-4 rounded-md bg-white mb-8 space-y-4 shadow-custom">
            <x-fieldset title="发信驱动">
                <x-fieldset-radio id="mail[default]" name="mail[default]" data-select="mailer" value="smtp" checked>SMTP</x-fieldset-radio>
            </x-fieldset>

            <div class="mb-4" data-mailer-driver="smtp">
                <form method="post" data-system-settings data-admin-method="put" action="{{ route('admin.settings.save') }}" class="space-y-4">
                    <div>
                        <label for="mail[mailers][smtp][host]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>主机地址</label>
                        <x-input type="text" name="mail[mailers][smtp][host]" id="mail[mailers][smtp][host]" value="{{ $configs['mail']['mailers']['smtp']['host'] ?? '' }}" placeholder="请输入 SMTP 主机地址"/>
                    </div>
                    <div>
                        <label for="mail[mailers][smtp][port]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>连接端口</label>
                        <x-input type="number" name="mail[mailers][smtp][port]" id="mail[mailers][smtp][port]" value="{{ $configs['mail']['mailers']['smtp']['port'] ?? 587 }}" placeholder="请输入 SMTP 主机连接端口"/>
                    </div>
                    <div>
                        <label for="mail[mailers][smtp][username]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>用户名</label>
                        <x-input type="text" name="mail[mailers][smtp][username]" id="mail[mailers][smtp][username]" value="{{ $configs['mail']['mailers']['smtp']['username'] ?? '' }}" placeholder="请输入用户名"/>
                    </div>
                    <div>
                        <label for="mail[mailers][smtp][password]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>密码</label>
                        <x-input type="password" name="mail[mailers][smtp][password]" id="mail[mailers][smtp][password]" value="{{ $configs['mail']['mailers']['smtp']['password'] ?? '' }}" placeholder="请输入密码"/>
                    </div>
                    <div>
                        <label for="mail[mailers][smtp][encryption]" class="block text-sm font-medium text-gray-700">加密方式</label>
                        <x-input type="text" name="mail[mailers][smtp][encryption]" id="mail[mailers][smtp][encryption]" value="{{ $configs['mail']['mailers']['smtp']['encryption'] ?? '' }}" placeholder="请输入加密方式(ssl, tls)"/>
                    </div>
                    <div>
                        <label for="mail[mailers][smtp][timeout]" class="block text-sm font-medium text-gray-700">连接超时时间(秒)</label>
                        <x-input type="number" name="mail[mailers][smtp][timeout]" id="mail[mailers][smtp][timeout]" value="{{ $configs['mail']['mailers']['smtp']['timeout'] ?? 10 }}" placeholder="请输入连接超时时间(秒)"/>
                    </div>
                    <div>
                        <label for="mail[from][address]" class="block text-sm font-medium text-gray-700">发件人地址</label>
                        <x-input type="email" name="mail[from][address]" id="mail[from][address]" value="{{ $configs['mail']['from']['address'] ?? '' }}" placeholder="请输入发件人邮箱地址"/>
                    </div>
                    <div>
                        <label for="mail[from][name]" class="block text-sm font-medium text-gray-700">发件人名称</label>
                        <x-input type="text" name="mail[from][name]" id="mail[from][name]" value="{{ $configs['mail']['from']['name'] ?? '' }}" placeholder="请输入发件人名称"/>
                    </div>

                    <input type="hidden" name="mail[default]" value="smtp">
                    <input type="hidden" name="mail[mailers][smtp][transport]" value="smtp">

                    <div class="text-right">
                        <x-button type="button" id="mail-test" class="vi-button-secondary">发送测试邮件</x-button>
                        <x-button type="submit">保存更改</x-button>
                    </div>
                </form>
            </div>
        </div>

        <h2 class="section-title" tabindex="-1" id="site-update">容器更新</h2>
        <div class="relative p-4 rounded-md bg-white mb-8 shadow-custom text-gray-600">
            <p>VanillaImage {{ config('app.release') }}</p>
            <p>请备份数据库和媒体，再按项目文档更新容器镜像。</p>
        </div>
    </div>

    @push('scripts')
        <script>
            $('#mail-test').click(function () {
                Swal.fire({
                    title: '请输入接收测试邮件的邮箱',
                    input: 'email',
                    inputValue: '',
                    inputAttributes: {
                        type: 'email',
                        autocapitalize: 'off'
                    },
                    showCancelButton: true,
                    confirmButtonText: '发送测试邮件',
                    cancelButtonText: '取消',
                    showLoaderOnConfirm: true,
                    preConfirm: (value) => {
                        return axios.post('{{ route('admin.settings.mail.test') }}', {
                            email: value,
                        }).then(response => {
                            if (! response.data.status) {
                                throw new Error(response.data.message)
                            }
                            return response.data;
                        }).catch(error => Swal.showValidationMessage(window.viEscapeHtml(error.response?.data?.message || error.message || '发送失败，请检查已保存的邮件配置。')));
                    },
                    allowOutsideClick: () => !Swal.isLoading()
                }).then((result) => {
                    if (result.isConfirmed) {
                        toastr[result.value.status ? 'success' : 'warning'](result.value.message);
                    }
                })
            });

        </script>
    @endpush

</x-app-layout>

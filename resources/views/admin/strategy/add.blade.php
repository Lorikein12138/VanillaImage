@section('title', '创建储存策略')

@include('admin.workspace')

<x-app-layout>
    <div class="admin-workspace admin-editor">
        <a class="admin-back" href="{{ route('admin.strategies') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>储存策略管理</a>
        @include('admin.strategy.tips')

        <div class="md:mt-0 md:col-span-2">
            <form data-admin-method="post" data-return="{{ route('admin.strategies') }}" action="{{ route('admin.strategy.create') }}" method="POST">
                <div class="overflow-hidden rounded-md">
                    <div class="px-4 py-5 bg-white sm:p-6 space-y-4 shadow-custom">
                        <h2 class="admin-subheading">基本信息</h2>
                        @include('admin.strategy.groups')

                        <div class="col-span-6">
                            <label for="name" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>名称</label>
                            <x-input type="text" name="name" id="name" placeholder="请输入策略名称" autocomplete="name" />
                        </div>

                        <div class="col-span-6">
                            <label for="intro" class="block text-sm font-medium text-gray-700">简介</label>
                            <x-textarea id="intro" name="intro" rows="3" placeholder="请输入简介，可为空"></x-textarea>
                        </div>

                        <h2 class="admin-subheading">储存连接</h2>
                        <div class="col-span-6 sm:col-span-3">
                            <label for="key" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>储存策略</label>
                            <x-select id="key" name="key" required>
                                @foreach(\App\Models\Strategy::DRIVERS as $key => $driver)
                                <option value="{{ $key }}" {{ $loop->first ? 'selected' : '' }}>{{ $driver }}</option>
                                @endforeach
                            </x-select>
                        </div>

                        <div class="col-span-6 mb-4" hidden data-driver="{{ \App\Enums\StrategyKey::Local }}">
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="local-configs[url]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>访问网址</label>
                                <x-input type="text" name="configs[url]" id="local-configs[url]" placeholder="请输入图片访问域名，需要加 http(s)://" />
                                <small class="text-orange-500"><i class="fas fa-exclamation"></i>
                                    本地储存的访问网址必须有根路径，例如：https://images.example.com/uploads 中的 uploads 就是根路径，且根路径不能和其他策略重复。修改根路径直接影响已经上传并已使用的链接的访问。
                                </small>
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="local-configs[queries]" class="block text-sm font-medium text-gray-700">URL Queries</label>
                                <x-input type="text" name="configs[queries]" id="local-configs[queries]" placeholder="请输入 url 额外参数" />
                            </div>
                            <div class="col-span-6">
                                <div class="col-span-6 sm:col-span-3 mb-4">
                                    <label for="local-configs[root]" class="block text-sm font-medium text-gray-700">储存路径</label>
                                    <x-input type="text" name="configs[root]" id="local-configs[root]" placeholder="图片保存位置，默认：{{ config('filesystems.disks.uploads.root') }}" />
                                    <small class="text-orange-500"><i class="fas fa-exclamation"></i> 储存路径为绝对路径，设置错误或没有读写权限可能会导致图片保存失败。如果储存路径与其他策略相同，那么请注意使用角色组的路径命名规则、文件命名规则来区分不同文件夹，否则可能会因为名称重复而导致图片物理文件被覆盖。</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-span-6 mb-4" hidden data-driver="{{ \App\Enums\StrategyKey::S3 }}">
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="s3-configs[url]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>访问域名</label>
                                <x-input type="url" name="configs[url]" id="s3-configs[url]" placeholder="请输入图片访问域名 http(s)://" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="s3-configs[queries]" class="block text-sm font-medium text-gray-700">URL Queries</label>
                                <x-input type="text" name="configs[queries]" id="s3-configs[queries]" placeholder="请输入 url 额外参数" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="s3-configs[access_key_id]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>AccessKeyId</label>
                                <x-input type="text" name="configs[access_key_id]" id="s3-configs[access_key_id]" placeholder="请输入 AccessKeyId" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="s3-configs[secret_access_key]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>SecretAccessKey</label>
                                <x-input type="password" name="configs[secret_access_key]" id="s3-configs[secret_access_key]" placeholder="请输入 SecretAccessKey" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="s3-configs[endpoint]" class="block text-sm font-medium text-gray-700">连接地址</label>
                                <x-input type="url" name="configs[endpoint]" id="s3-configs[endpoint]" placeholder="请输入连接地址" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="s3-configs[region]" class="block text-sm font-medium text-gray-700">区域(region)</label>
                                <x-input type="text" name="configs[region]" id="s3-configs[region]" placeholder="请输入区域，例如：us-east-1" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="s3-configs[bucket]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>储存桶名称</label>
                                <x-input type="text" name="configs[bucket]" id="s3-configs[bucket]" placeholder="请输入储存桶名称" />
                            </div>
                        </div>

                        <div class="col-span-6 mb-4" hidden data-driver="{{ \App\Enums\StrategyKey::Oss }}">
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="oss-configs[url]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>访问域名</label>
                                <x-input type="url" name="configs[url]" id="oss-configs[url]" placeholder="请输入图片访问域名 http(s)://" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="oss-configs[queries]" class="block text-sm font-medium text-gray-700">URL Queries</label>
                                <x-input type="text" name="configs[queries]" id="oss-configs[queries]" placeholder="请输入 url 额外参数" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="oss-configs[access_key_id]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>AccessKeyId</label>
                                <x-input type="text" name="configs[access_key_id]" id="oss-configs[access_key_id]" placeholder="请输入 AccessKeyId" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="oss-configs[access_key_secret]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>AccessKeySecret</label>
                                <x-input type="password" name="configs[access_key_secret]" id="oss-configs[access_key_secret]" placeholder="请输入 AccessKeySecret" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="oss-configs[endpoint]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>地域节点(Endpoint)</label>
                                <x-input type="text" name="configs[endpoint]" id="oss-configs[endpoint]" placeholder="请输入所属地域节点，例如：oss-cn-beijing.aliyuncs.com" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="oss-configs[bucket]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>Bucket 名称</label>
                                <x-input type="text" name="configs[bucket]" id="oss-configs[bucket]" placeholder="请输入 Bucket 名称" />
                            </div>
                        </div>

                        <div class="col-span-6 mb-4" hidden data-driver="{{ \App\Enums\StrategyKey::Cos }}">
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="cos-configs[url]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>访问域名</label>
                                <x-input type="url" name="configs[url]" id="cos-configs[url]" placeholder="请输入图片访问域名 http(s)://" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="cos-configs[queries]" class="block text-sm font-medium text-gray-700">URL Queries</label>
                                <x-input type="text" name="configs[queries]" id="cos-configs[queries]" placeholder="请输入 url 额外参数" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="cos-configs[app_id]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>AppId</label>
                                <x-input type="text" name="configs[app_id]" id="cos-configs[app_id]" placeholder="请输入 AppId" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="cos-configs[secret_id]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>SecretId</label>
                                <x-input type="text" name="configs[secret_id]" id="cos-configs[secret_id]" placeholder="请输入 SecretId" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="cos-configs[secret_key]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>SecretKey</label>
                                <x-input type="password" name="configs[secret_key]" id="cos-configs[secret_key]" placeholder="请输入 SecretKey" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="cos-configs[region]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>所属地域</label>
                                <x-input type="text" name="configs[region]" id="cos-configs[region]" placeholder="请输入所属地域，例如：ap-chengdu" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="cos-configs[bucket]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>储存桶名称</label>
                                <x-input type="text" name="configs[bucket]" id="cos-configs[bucket]" placeholder="请输入储存桶名称" />
                                <small class="text-gray-500"><i class="fas fa-exclamation-circle"></i> 腾讯云储存桶名称由 名称+appid 组合，例如：test-125146xxxx，此处应该填写 test</small>
                            </div>
                        </div>

                        <div class="col-span-6 mb-4" hidden data-driver="{{ \App\Enums\StrategyKey::Kodo }}">
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="kodo-configs[url]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>访问域名</label>
                                <x-input type="url" name="configs[url]" id="kodo-configs[url]" placeholder="请输入图片访问域名 http(s)://" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="kodo-configs[queries]" class="block text-sm font-medium text-gray-700">URL Queries</label>
                                <x-input type="text" name="configs[queries]" id="kodo-configs[queries]" placeholder="请输入 url 额外参数" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="kodo-configs[access_key]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>AccessKey</label>
                                <x-input type="text" name="configs[access_key]" id="kodo-configs[access_key]" placeholder="请输入 AccessKey" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="kodo-configs[secret_key]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>SecretKey</label>
                                <x-input type="password" name="configs[secret_key]" id="kodo-configs[secret_key]" placeholder="请输入 SecretKey" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="kodo-configs[bucket]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>Bucket</label>
                                <x-input type="text" name="configs[bucket]" id="kodo-configs[bucket]" placeholder="请输入 Bucket" />
                            </div>
                        </div>

                        <div class="col-span-6 mb-4" hidden data-driver="{{ \App\Enums\StrategyKey::Uss }}">
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="uss-configs[url]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>访问域名</label>
                                <x-input type="url" name="configs[url]" id="uss-configs[url]" placeholder="请输入图片访问域名 http(s)://" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="uss-configs[queries]" class="block text-sm font-medium text-gray-700">URL Queries</label>
                                <x-input type="text" name="configs[queries]" id="uss-configs[queries]" placeholder="请输入 url 额外参数" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="uss-configs[service]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>服务名称</label>
                                <x-input type="text" name="configs[service]" id="uss-configs[service]" placeholder="请输入服务名称" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="uss-configs[operator]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>操作员名称</label>
                                <x-input type="text" name="configs[operator]" id="uss-configs[operator]" placeholder="请输入操作员名称" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="uss-configs[password]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>操作员密码</label>
                                <x-input type="password" name="configs[password]" id="uss-configs[password]" placeholder="请输入操作员密码" />
                            </div>
                        </div>

                        <div class="col-span-6 mb-4" hidden data-driver="{{ \App\Enums\StrategyKey::Sftp }}">
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="sftp-configs[url]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>访问域名</label>
                                <x-input type="url" name="configs[url]" id="sftp-configs[url]" placeholder="请输入图片访问域名 http(s)://" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="sftp-configs[queries]" class="block text-sm font-medium text-gray-700">URL Queries</label>
                                <x-input type="text" name="configs[queries]" id="sftp-configs[queries]" placeholder="请输入 url 额外参数" />
                            </div>
                            <div class="col-span-6 sm:col-span-3 mb-4">
                                <label for="sftp-configs[root]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>根目录</label>
                                <x-input type="text" name="configs[root]" id="sftp-configs[root]" placeholder="请输入根目录路径" value="/" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="sftp-configs[host]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>主机地址</label>
                                <x-input type="text" name="configs[host]" id="sftp-configs[host]" placeholder="请输入主机地址，例如：127.0.0.1" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="sftp-configs[port]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>连接端口</label>
                                <x-input type="number" name="configs[port]" id="sftp-configs[port]" placeholder="请输入连接端口" value="22" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="sftp-configs[username]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>用户名</label>
                                <x-input type="text" name="configs[username]" id="sftp-configs[username]" placeholder="请输入用户名" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="sftp-configs[password]" class="block text-sm font-medium text-gray-700"><span class="text-yellow-500">*</span>密码</label>
                                <x-input type="password" name="configs[password]" id="sftp-configs[password]" placeholder="如果使用私钥连接，可为空" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="sftp-configs[private_key]" class="block text-sm font-medium text-gray-700"><span class="text-yellow-500">*</span>私钥</label>
                                <x-textarea name="configs[private_key]" id="sftp-configs[private_key]" placeholder="输入私钥文本内容，如果使用密码连接，可为空"></x-textarea>
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="sftp-configs[passphrase]" class="block text-sm font-medium text-gray-700">私钥口令</label>
                                <x-input type="password" name="configs[passphrase]" id="sftp-configs[passphrase]" placeholder="如果未设置私钥或私钥未设置口令，可为空" />
                            </div>
                            <div class="col-span-6">
                                <label for="sftp-configs[use_agent]" class="block text-sm font-medium mb-2 text-gray-700">是否使用代理</label>
                                <x-switch id="sftp-configs[use_agent]" name="configs[use_agent]" aria-label="启用代理" value="1"></x-switch>
                            </div>
                        </div>

                        <div class="col-span-6 mb-4" hidden data-driver="{{ \App\Enums\StrategyKey::Ftp }}">
                            @if(! extension_loaded('ftp'))
                                <p class="bg-yellow-500 p-2 mb-4 rounded text-sm text-white">
                                    <i class="fas fa-exclamation-circle"></i> 系统检测到 ftp 拓展未启用，可能无法正常使用 FTP 储存方式。
                                </p>
                            @endif
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="ftp-configs[url]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>访问域名</label>
                                <x-input type="url" name="configs[url]" id="ftp-configs[url]" placeholder="请输入图片访问域名 http(s)://" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="ftp-configs[queries]" class="block text-sm font-medium text-gray-700">URL Queries</label>
                                <x-input type="text" name="configs[queries]" id="ftp-configs[queries]" placeholder="请输入 url 额外参数" />
                            </div>
                            <div class="col-span-6 sm:col-span-3 mb-4">
                                <label for="ftp-configs[root]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>根目录</label>
                                <x-input type="text" name="configs[root]" id="ftp-configs[root]" placeholder="请输入根目录路径" value="/" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="ftp-configs[host]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>主机地址</label>
                                <x-input type="text" name="configs[host]" id="ftp-configs[host]" placeholder="请输入主机地址，例如：127.0.0.1" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="ftp-configs[port]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>连接端口</label>
                                <x-input type="number" name="configs[port]" id="ftp-configs[port]" placeholder="请输入连接端口 21/20" value="20" />
                                <small class="text-gray-500"><i class="fas fa-exclamation-circle"></i> 通常情况下，FTP 的被动模式连接端口为 21，主动模式为 20</small>
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="ftp-configs[username]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>用户名</label>
                                <x-input type="text" name="configs[username]" id="ftp-configs[username]" placeholder="请输入用户名" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="ftp-configs[password]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>密码</label>
                                <x-input type="password" name="configs[password]" id="ftp-configs[password]" placeholder="请输入密码" />
                            </div>
                            <div class="col-span-6">
                                <label for="ftp-configs[ssl]" class="block text-sm font-medium mb-2 text-gray-700">加密连接</label>
                                <x-switch id="ftp-configs[ssl]" name="configs[ssl]" aria-label="使用 SSL" value="1"></x-switch>
                            </div>
                            <div class="col-span-6">
                                <label for="ftp-configs[passive]" class="block text-sm font-medium my-2 text-gray-700">被动模式</label>
                                <x-switch id="ftp-configs[passive]" name="configs[passive]" aria-label="使用被动模式" value="1"></x-switch>
                            </div>
                        </div>

                        <div class="col-span-6 mb-4" hidden data-driver="{{ \App\Enums\StrategyKey::Webdav }}">
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="webdav-configs[url]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>访问域名</label>
                                <x-input type="url" name="configs[url]" id="webdav-configs[url]" placeholder="请输入图片访问域名 http(s)://" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="webdav-configs[queries]" class="block text-sm font-medium text-gray-700">URL Queries</label>
                                <x-input type="text" name="configs[queries]" id="webdav-configs[queries]" placeholder="请输入 url 额外参数" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="webdav-configs[base_uri]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>连接地址</label>
                                <x-input type="url" name="configs[base_uri]" id="webdav-configs[base_uri]" placeholder="请输入连接地址" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="webdav-configs[username]" class="block text-sm font-medium text-gray-700">用户名</label>
                                <x-input type="text" name="configs[username]" id="webdav-configs[username]" placeholder="请输入用户名" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="webdav-configs[password]" class="block text-sm font-medium text-gray-700">密码</label>
                                <x-input type="password" name="configs[password]" id="webdav-configs[password]" placeholder="请输入密码" />
                            </div>
                        </div>

                        <div class="col-span-6 mb-4" hidden data-driver="{{ \App\Enums\StrategyKey::Minio }}">
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="minio-configs[url]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>访问域名</label>
                                <x-input type="url" name="configs[url]" id="minio-configs[url]" placeholder="请输入图片访问域名 http(s)://" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="minio-configs[queries]" class="block text-sm font-medium text-gray-700">URL Queries</label>
                                <x-input type="text" name="configs[queries]" id="minio-configs[queries]" placeholder="请输入 url 额外参数" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="minio-configs[access_key]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>AccessKey</label>
                                <x-input type="text" name="configs[access_key]" id="minio-configs[access_key]" placeholder="请输入 AccessKey" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="minio-configs[secret_key]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>SecretKey</label>
                                <x-input type="password" name="configs[secret_key]" id="minio-configs[secret_key]" placeholder="请输入 SecretKey" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="minio-configs[endpoint]" class="block text-sm font-medium text-gray-700">连接地址</label>
                                <x-input type="url" name="configs[endpoint]" id="minio-configs[endpoint]" placeholder="请输入连接地址" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="minio-configs[region]" class="block text-sm font-medium text-gray-700">区域(region)</label>
                                <x-input type="text" name="configs[region]" id="minio-configs[region]" placeholder="请输入区域，例如：us-east-1" />
                            </div>
                            <div class="col-span-3 sm:col-span-2 mb-4">
                                <label for="minio-configs[bucket]" class="block text-sm font-medium text-gray-700"><span class="text-red-600">*</span>Bucket 名称</label>
                                <x-input type="text" name="configs[bucket]" id="minio-configs[bucket]" placeholder="请输入 Bucket 名称" />
                            </div>
                        </div>
                    </div>
                    <div class="admin-form-actions">
                        <a class="vi-button vi-button-secondary" href="{{ route('admin.strategies') }}">取消</a>
                        <x-button>确认创建</x-button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

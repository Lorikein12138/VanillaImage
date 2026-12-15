@if(! ini_get('file_uploads'))
    <p class="bg-red-500 p-2 mb-2 rounded text-sm text-white">
        <i class="fas fa-exclamation-circle"></i> 当前系统监测到运行环境关闭了 HTTP 上传文件权限(file_uploads=off)，请更改 PHP 此项配置，否则无法上传文件。
    </p>
@endif
<p class="admin-tip">单张上传上限受服务器配置限制，文件最大 {{ ini_get('upload_max_filesize') }}，请求最大 {{ ini_get('post_max_size') }}。</p>
<details class="admin-notes">
    <summary>原图保护与水印的性能影响</summary>
    <p>动态处理和缓存会增加服务器负载。使用第三方储存时，可以优先使用服务商提供的图片处理规则。</p>
</details>

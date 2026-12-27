@section('title', '图库')

@section('gallery-header-actions')
    <button type="button" class="header-button image-select-toggle" id="image-select-toggle"
            aria-pressed="false" aria-controls="images-grid image-selection-mobile">选择</button>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/justified-gallery/justifiedGallery.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/viewer-js/viewer.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/context-js/context-js.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gallery.css') }}?v={{ filemtime(public_path('css/gallery.css')) }}">
@endpush

<x-app-layout>
    <div class="image-workbench">
        <div class="image-toolbar" aria-label="图片工具栏">
            <div class="image-browse-tools">
                <button type="button" class="header-button" id="album-toggle" aria-label="选择相册，当前未分类" aria-controls="drawer" aria-expanded="false"><i class="fas fa-folder-open" aria-hidden="true"></i> <span id="current-album">未分类</span> <i class="fas fa-angle-down" aria-hidden="true"></i></button>
                <form id="images-search" role="search">
                    <input type="search" id="search" aria-label="搜索图库" placeholder="搜索图片" enterkeyhint="search">
                    <button type="submit" class="icon-button" aria-label="搜索图片"><i class="fas fa-search" aria-hidden="true"></i></button>
                </form>
                <div class="image-desktop-filters">
                    <div class="image-order-control">
                        <x-dropdown>
                            <x-slot name="trigger">
                                <button id="order" type="button" class="header-button" aria-labelledby="image-order-label image-order-value">
                                    <span id="image-order-label" class="sr-only">图片排序</span>
                                    <span id="image-order-value">最新</span>
                                    <i class="fas fa-angle-down" aria-hidden="true"></i>
                                </button>
                            </x-slot>
                            <x-slot name="content">
                                @foreach(['newest' => '最新', 'earliest' => '最早', 'utmost' => '最大', 'least' => '最小'] as $sort => $label)
                                    <button type="button" class="vi-dropdown-link image-order-option" data-image-order="{{ $sort }}"
                                            aria-pressed="{{ $sort === 'newest' ? 'true' : 'false' }}">
                                        <span>{{ $label }}</span>
                                        <i class="fas fa-check" aria-hidden="true"></i>
                                    </button>
                                @endforeach
                            </x-slot>
                        </x-dropdown>
                    </div>
                    <x-dropdown>
                        <x-slot name="trigger">
                            <button id="permission" type="button" class="header-button" aria-labelledby="image-permission-label image-permission-value">
                                <span id="image-permission-label" class="sr-only">筛选图片权限</span>
                                <span id="image-permission-value">全部可见性</span>
                                <i class="fas fa-angle-down" aria-hidden="true"></i>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            @foreach(['all' => '全部', 'public' => '公开', 'private' => '私有'] as $permission => $label)
                                <button type="button" class="vi-dropdown-link image-order-option" data-image-permission="{{ $permission }}"
                                        aria-pressed="{{ $permission === 'all' ? 'true' : 'false' }}">
                                    <span>{{ $label }}</span><i class="fas fa-check" aria-hidden="true"></i>
                                </button>
                            @endforeach
                        </x-slot>
                    </x-dropdown>
                </div>
                <button type="button" class="header-button image-filter-toggle" id="image-filter-toggle" aria-controls="drawer" aria-expanded="false"><i class="fas fa-sliders-h" aria-hidden="true"></i>筛选</button>
                <button type="button" class="vi-button" id="image-upload" aria-haspopup="dialog">
                    <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i><span>上传到未分类</span>
                </button>
            </div>
            <div class="image-selection-desktop" aria-label="已选图片操作">
                <strong class="image-selection-count" role="status"></strong>
                <button type="button" class="header-button image-select-loaded">全选已加载</button>
                <button type="button" class="header-button" id="image-deselect">取消选择</button>
                <button type="button" class="header-button header-button-accent" data-operate="copy-url" hidden><i class="fas fa-link" aria-hidden="true"></i>复制直链</button>
                <button type="button" class="header-button" data-operate="rename" hidden>重命名</button>
                <button type="button" class="header-button" data-operate="detail" hidden>详细信息</button>
                <button type="button" class="header-button" data-operate="movements" hidden>移动</button>
                <button type="button" class="header-button" data-operate="permission" hidden>权限</button>
                <button type="button" class="header-button" data-operate="delete" hidden>删除</button>
                <x-dropdown>
                    <x-slot name="trigger">
                        <button type="button" class="header-button">更多 <i class="fas fa-angle-down" aria-hidden="true"></i></button>
                    </x-slot>
                    <x-slot name="content">
                        @foreach(['preview' => '预览原图', 'copies' => '复制其他格式', 'copy' => '复制图片', 'open' => '新窗口打开', 'remove' => '移出当前相册'] as $operation => $label)
                            <button type="button" class="vi-dropdown-link" data-operate="{{ $operation }}" hidden>{{ $label }}</button>
                        @endforeach
                    </x-slot>
                </x-dropdown>
            </div>
        </div>
        <div class="image-filter-summary" hidden>
            <span role="status"></span>
            <button type="button" class="header-button image-clear-filters">清除筛选</button>
        </div>
        <div id="image-upload-notice" class="image-upload-notice vi-message vi-message-success" hidden>
            <p role="status"></p><button type="button" class="header-button image-clear-filters">清除筛选</button>
        </div>
        <div class="image-gallery">
            <div id="images-scroll" class="absolute inset-0 overflow-y-auto select-none">
                <div id="images-grid"></div>
                <x-gallery-empty id="image-empty" heading-id="image-empty-heading" hidden>
                    <button type="button" class="vi-button" id="image-empty-upload" aria-haspopup="dialog">
                        <i class="fas fa-plus" aria-hidden="true"></i>上传图片
                    </button>
                    <button type="button" class="vi-button image-clear-filters" hidden>清除筛选</button>
                </x-gallery-empty>
                <p id="images-loading" class="image-list-status" role="status" hidden>正在加载图片</p>
                <button type="button" id="images-more" class="header-button" hidden>加载更多</button>
            </div>
        </div>
        <div id="image-selection-mobile" class="image-selection-mobile" aria-label="已选图片操作">
            <strong class="image-selection-count" role="status"></strong>
            <button type="button" class="header-button image-select-loaded">全选</button>
            <button type="button" class="header-button" data-operate="movements" hidden>移动</button>
            <button type="button" class="header-button" id="image-selection-more" aria-controls="drawer" aria-expanded="false" disabled>更多</button>
        </div>
        <div class="image-overlays">
            <div id="drawer-mask" class="absolute hidden inset-0"></div>
            <aside id="drawer" class="image-drawer" role="dialog" aria-modal="true" aria-labelledby="drawer-title" inert>
                <div class="flex justify-between items-center text-md px-3 py-1 border-b">
                    <h2 id="drawer-title"></h2><button type="button" class="icon-button" id="album-create-toggle" aria-label="新建相册" aria-expanded="false" hidden><i class="fas fa-plus" aria-hidden="true"></i></button>
                    <button type="button" class="icon-button" id="drawer-close" aria-label="关闭"><i class="fas fa-times" aria-hidden="true"></i></button>
                </div>
                <div id="drawer-content" class="overflow-y-auto"></div>
            </aside>
        </div>
    </div>
    <x-upload embedded />

    <template id="image-filters-tpl">
        <form class="image-sheet-form" id="image-filters">
            <label for="image-filter-order">排序</label>
            <select id="image-filter-order" name="order">
                <option value="newest">最新</option><option value="earliest">最早</option>
                <option value="utmost">最大</option><option value="least">最小</option>
            </select>
            <label for="image-filter-permission">可见性</label>
            <select id="image-filter-permission" name="permission">
                <option value="all">全部</option><option value="public">公开</option><option value="private">私有</option>
            </select>
            <button type="submit" class="vi-button">应用筛选</button>
            <button type="reset" class="header-button">重置排序和筛选</button>
        </form>
    </template>

    <template id="image-selection-menu-tpl">
        <div class="image-sheet-actions">
            @foreach(['copy-url' => '复制直链', 'copies' => '复制其他格式', 'open' => '新窗口打开', 'rename' => '重命名', 'detail' => '详细信息', 'permission' => '设置权限', 'remove' => '移出当前相册', 'delete' => '删除'] as $operation => $label)
                <button type="button" class="header-button" data-operate="{{ $operation }}" hidden>{{ $label }}</button>
            @endforeach
        </div>
    </template>

    <template id="images-item-tpl">
        <div class="images-item">
            <button type="button" class="image-selector" aria-label="选择图片" aria-pressed="false"><i class="fas fa-check" aria-hidden="true"></i></button>
            <button type="button" class="image-mask" aria-label="预览原图">
                <span class="filename"></span>
                <span class="date"></span>
            </button>
            <img alt="" draggable="false">
        </div>
    </template>

    <script type="text/html" id="albums-container-tpl">
        <div id="albums-container" class="flex flex-col justify-center items-center w-full p-3 space-y-2">
            <div id="album-add" class="flex flex-col w-full hidden border rounded p-2">
                <p role="alert" class="error-message vi-message vi-message-error mb-2 hidden"></p>
                <form class="w-full space-y-2" action="{{ route('user.album.create') }}">
                    <input type="text" class="w-full rounded px-2.5 py-1.5 text-sm border-0 bg-gray-200" name="name" aria-label="相册名称" placeholder="请输入名称">
                    <textarea class="w-full resize-y rounded-md text-sm border-0 bg-gray-200" name="intro" aria-label="相册简介" placeholder="请输入简介"></textarea>
                    <button class="vi-button w-full">创建相册</button>
                </form>
            </div>
            <div class="albums-item album-uncategorized">
                <button type="button" class="album-select" aria-pressed="false">未分类</button>
            </div>
        </div>
    </script>

    <script type="text/html" id="albums-item-tpl">
        <div class="albums-item">
            <button type="button" class="album-select" aria-pressed="false"><span class="name"></span> <span class="album-count"></span></button>
            <div class="album-actions">
                <button class="update icon-button" type="button" aria-label="编辑相册"><i class="fas fa-edit" aria-hidden="true"></i></button>
                <button class="delete icon-button" type="button" aria-label="删除相册"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>
            </div>
            </div>
    </script>

    <script type="text/html" id="album-update-tpl">
        <div id="album-edit" data-id="__id__" class="flex flex-col w-full border rounded p-2">
            <p role="alert" class="error-message vi-message vi-message-error mb-2 hidden"></p>
            <form class="w-full space-y-2" action="{{ route('user.album.update', ['id' => '__id__']) }}">
                <input type="text" class="w-full rounded px-2.5 py-1.5 text-sm border-0 bg-gray-200" placeholder="请输入名称" name="name" aria-label="相册名称" >
                <textarea class="w-full resize-y rounded-md text-sm border-0 bg-gray-200" name="intro" aria-label="相册简介" placeholder="请输入简介"></textarea>
                <button class="vi-button w-full">确认修改</button>
            </form>
        </div>
    </script>

    <script type="text/html" id="image-detail-tpl">
        <div class="image-detail-fields">
            <div>
                <span class="text-sm font-semibold">相册名称</span>
                <p class="my-2 break-words text-gray-700">__album_name__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">使用策略</div>
                <p class="my-2 break-words text-gray-600">__strategy_name__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">图片名称</div>
                <p class="my-2 break-words text-gray-600">__filename__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">图片原始名称</div>
                <p class="my-2 break-words text-gray-600">__origin_name__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">图片大小</div>
                <p class="my-2 break-words text-gray-600">__size__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">图片类型</div>
                <p class="my-2 break-words text-gray-600">__mimetype__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">尺寸</div>
                <p class="my-2 break-words text-gray-600">__width__ * __height__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">MD5</div>
                <p class="my-2 break-words text-gray-600">__md5__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">SHA-1</div>
                <p class="my-2 break-words text-gray-600">__sha1__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">权限</div>
                <p class="my-2 break-words text-gray-600">__permission__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">上传 IP</div>
                <p class="my-2 break-words text-gray-600">__uploaded_ip__</p>
            </div>
            <div>
                <div class="text-sm font-semibold">上传时间</div>
                <p class="my-2 break-words text-gray-600">__created_at__</p>
            </div>
        </div>
    </script>

    @push('scripts')
        <script src="{{ asset('js/justified-gallery/jquery.justifiedGallery.min.js') }}"></script>
        <script src="{{ asset('js/viewer-js/viewer.min.js') }}"></script>
        <script src="{{ asset('js/dragselect/ds.min.js') }}"></script>
        <script src="{{ asset('js/context-js/context-js.js') }}"></script>
        <script src="{{ asset('js/clipboard/index.browser.js') }}"></script>
        <script src="{{ asset('js/gallery-workspace.js') }}?v={{ filemtime(public_path('js/gallery-workspace.js')) }}"
                data-images="{{ route('user.images') }}"
                data-albums="{{ route('user.albums') }}"
                data-movement="{{ route('user.images.movement') }}"
                data-permission="{{ route('user.images.permission') }}"
                data-rename="{{ route('user.images.rename') }}"
                data-delete-images="{{ route('user.images.delete') }}"
                data-image="{{ route('user.image', ['id' => '__id__']) }}"
                data-delete-album="{{ route('user.album.delete', ['id' => '__id__']) }}"></script>
    @endpush
</x-app-layout>

@section('title', '图库')

@section('gallery-header-actions')
    <button type="button" class="header-button image-select-toggle" id="image-select-toggle"
            aria-pressed="false" aria-controls="images-grid image-selection-mobile">选择</button>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/justified-gallery/justifiedGallery.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/viewer-js/viewer.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/context-js/context-js.css') }}">
@endpush

<x-app-layout>
    <div class="image-workbench">
        <div class="image-toolbar" aria-label="图片工具栏">
            <div class="image-browse-tools">
                <button type="button" class="header-button" id="album-toggle" aria-label="选择相册，当前未分类" aria-controls="drawer" aria-expanded="false"><i class="fas fa-folder-open" aria-hidden="true"></i> <span id="current-album">未分类</span> <i class="fas fa-angle-down" aria-hidden="true"></i></button>
                <form id="images-search" role="search"><input type="search" id="search" aria-label="搜索图库" placeholder="搜索图片"></form>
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
                                            aria-pressed="{{ $sort === 'newest' ? 'true' : 'false' }}" @click="setOrderBy('{{ $sort }}')">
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
                            <x-dropdown-link href="javascript:void(0)" @click="setPermission('all')">全部</x-dropdown-link>
                            <x-dropdown-link href="javascript:void(0)" @click="setPermission('public')">公开</x-dropdown-link>
                            <x-dropdown-link href="javascript:void(0)" @click="setPermission('private')">私有</x-dropdown-link>
                        </x-slot>
                    </x-dropdown>
                </div>
                <button type="button" class="header-button image-filter-toggle" id="image-filter-toggle" aria-controls="drawer" aria-expanded="false">筛选</button>
                <button type="button" class="vi-button" id="image-upload" aria-haspopup="dialog">
                    <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i><span>上传到未分类</span>
                </button>
            </div>
            <div class="image-selection-desktop" aria-label="已选图片操作">
                <strong class="image-selection-count" role="status"></strong>
                <button type="button" class="header-button" id="image-deselect">取消选择</button>
                <button type="button" class="header-button" data-operate="copy-url" hidden>复制直链</button>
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
                        @foreach(['preview' => '预览原图', 'copies' => '复制其他格式', 'copy' => '复制图片', 'open' => '新窗口打开', 'movements' => '移动到相册', 'remove' => '移出当前相册', 'permission' => '设置权限', 'delete' => '删除'] as $operation => $label)
                            <x-dropdown-link :data-operate="$operation" hidden href="javascript:void(0)">{{ $label }}</x-dropdown-link>
                        @endforeach
                    </x-slot>
                </x-dropdown>
            </div>
        </div>
        <div id="image-upload-notice" class="image-upload-notice vi-message vi-message-success" hidden>
            <p role="status"></p><button type="button" class="header-button image-clear-filters">清除筛选</button>
        </div>
        <div class="image-gallery">
            <div id="images-scroll" class="absolute inset-0 overflow-y-auto select-none">
                <div id="images-grid"></div>
                <div id="image-empty" class="vi-empty" hidden>
                    <span class="vi-empty-icon" aria-hidden="true"><i class="fas fa-inbox"></i></span><p role="status"></p>
                    <button type="button" class="header-button image-clear-filters" hidden>清除筛选</button>
                </div>
                <p id="images-loading" class="image-list-status" role="status" hidden>正在加载图片</p>
                <button type="button" id="images-more" class="header-button" hidden>加载更多</button>
            </div>
        </div>
        <div id="image-selection-mobile" class="image-selection-mobile" aria-label="已选图片操作">
            <strong class="image-selection-count" role="status"></strong>
            <button type="button" class="header-button" data-operate="movements" hidden>移动</button>
            <button type="button" class="header-button" id="image-selection-more" aria-controls="drawer" aria-expanded="false" disabled>更多</button>
        </div>
        <div class="image-overlays">
            <div id="drawer-mask" class="absolute hidden inset-0" onclick="drawer.close()"></div>
            <aside id="drawer" class="image-drawer" role="dialog" aria-modal="true" aria-labelledby="drawer-title" inert>
                <div class="flex justify-between items-center text-md px-3 py-1 border-b">
                    <h2 id="drawer-title"></h2><button type="button" class="icon-button" id="album-create-toggle" aria-label="新建相册" aria-expanded="false" hidden><i class="fas fa-plus" aria-hidden="true"></i></button>
                    <button type="button" class="icon-button" id="drawer-close" aria-label="关闭" onclick="drawer.close()"><i class="fas fa-times" aria-hidden="true"></i></button>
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
        </form>
    </template>

    <template id="image-selection-menu-tpl">
        <div class="image-sheet-actions">
            @foreach(['copy-url' => '复制直链', 'rename' => '重命名', 'detail' => '详细信息', 'permission' => '设置权限', 'remove' => '移出当前相册', 'delete' => '删除'] as $operation => $label)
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
                <form class="w-full space-y-2" action="/user/albums">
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
            <form class="w-full space-y-2" action="/user/albums/__id__">
                <input type="text" class="w-full rounded px-2.5 py-1.5 text-sm border-0 bg-gray-200" placeholder="请输入名称" name="name" aria-label="相册名称" >
                <textarea class="w-full resize-y rounded-md text-sm border-0 bg-gray-200" name="intro" aria-label="相册简介" placeholder="请输入简介" aria-label="相册简介"></textarea>
                <button class="vi-button w-full">确认修改</button>
            </form>
        </div>
    </script>

    <script type="text/html" id="image-detail-tpl">
        <div class="my-4 px-4 space-y-3">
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
                <div class="text-sm font-semibold">SHA-128</div>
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
        <script>
            const mobileViewport = matchMedia('(max-width: 767px)');
            const gridConfigs = {
                rowHeight: mobileViewport.matches ? 104 : 180,
                margins: 10,
                captions: false,
                border: 10,
                waitThumbnailsLoad: false,
            };

            const orderLabels = {newest: '最新', earliest: '最早', utmost: '最大', least: '最小'};
            const permissionLabels = {all: '全部可见性', public: '公开', private: '私有'};
            const filters = {order: 'newest', permission: 'all', keyword: ''};
            let selectedAlbum = {};
            let mobileSelecting = false;

            const IMAGES_SCROLL = '#images-scroll';
            const IMAGES_GRID = '#images-grid';
            const IMAGES_ITEM = '.images-item';
            const ALBUM_ITEM = '.albums-item';

            const $photos = $(IMAGES_GRID);
            const $scroll = $(IMAGES_SCROLL);
            const $toolbar = $('.image-toolbar');
            const $workbench = $('.image-workbench');
            const $drawer = $("#drawer");
            const $drawerMask = $('#drawer-mask');
            let previewTrigger = null;
            const viewer = new Viewer($photos.get(0), {
                url: 'data-original',
                shown() {
                    if (viewer.viewer.querySelector('.viewer-copy-link')) return;
                    const copy = document.createElement('button');
                    copy.type = 'button';
                    copy.className = 'header-button viewer-copy-link';
                    copy.textContent = '复制直链';
                    copy.addEventListener('click', () => copyDirectLink($(viewer.images[viewer.index]).closest(IMAGES_ITEM).get(0)));
                    viewer.viewer.append(copy);
                },
                hidden() {
                    restoreFocus(previewTrigger);
                    previewTrigger = null;
                },
            });

            function restoreFocus(target) {
                if (!target?.isConnected || !target.getClientRects().length || target.closest('[inert]')) {
                    target = document.querySelector(mobileViewport.matches ? '#image-select-toggle' : '#album-toggle');
                    if (!target.getClientRects().length) target = document.querySelector('#image-deselect');
                }
                target.focus({preventScroll: true});
            }

            function setImageName(card, filename) {
                card.find('.image-selector').attr('aria-label', `选择图片 ${filename}`);
                card.find('.filename').attr('title', filename).text(filename);
                card.find('.image-mask').attr('aria-label', `预览原图 ${filename} ${card.find('.date').text()}`.trim());
                card.find('img').attr('alt', filename);
            }

            const drawer = {
                open(title, content, callback, trigger = document.activeElement) {
                    this.trigger = trigger?.closest('.vi-dropdown')?.querySelector('[aria-expanded]') ?? trigger;
                    $toolbar.find('.vi-dropdown [aria-expanded=true]').each(function () {
                        this.closest('.vi-dropdown').dispatchEvent(new Event('close'));
                    });
                    $drawerMask.stop(true, true).fadeIn(120);
                    $drawer.addClass('is-open').prop('inert', false);
                    if (this.trigger?.getAttribute('aria-controls') === 'drawer') this.trigger.setAttribute('aria-expanded', 'true');
                    this.background = [...document.querySelectorAll('.workspace-header, .workspace-mobile-nav, .workspace-sidebar, .skip-link, .image-toolbar, .image-gallery, .image-selection-mobile, .image-upload-notice')]
                        .filter(element => !element.inert);
                    this.background.forEach(element => { element.inert = true; });
                    $('#drawer-title').text(title);
                    $('#drawer-content').html(content).scrollTop(0);
                    document.getElementById('drawer-close').focus({preventScroll: true});
                    callback && callback();
                },
                close({focus = true} = {}) {
                    if (!$drawer.hasClass('is-open')) return;
                    $drawerMask.stop(true, true).fadeOut(120);
                    $drawer.removeClass('is-open').prop('inert', true);
                    this.background.forEach(element => { element.inert = false; });
                    document.querySelector('.workspace-sidebar').inert = mobileViewport.matches;
                    if (this.trigger?.getAttribute('aria-controls') === 'drawer') this.trigger.setAttribute('aria-expanded', 'false');
                    $('#album-create-toggle').prop('hidden', true);
                    albumsInfinite?.destroy();
                    albumsInfinite = null;
                    if (focus) restoreFocus(this.trigger);
                },
            };

            function destroyGrid() {
                // The legacy plugin leaves its instance in jQuery's data cache on destroy.
                if ($photos.data('jg.controller')) $photos.justifiedGallery('destroy').removeData('jg.controller');
            }

            function updateGrid() {
                destroyGrid();
                if ($photos.children().length) $photos.justifiedGallery(gridConfigs);
                viewer.update();
            }

            let albumsInfinite = null;
            let page = 0;
            let lastPage = 1;
            let imageRequest = null;
            let uploadRefreshTimer = null;
            const uploadIds = new Set();

            function albumName() {
                return selectedAlbum.name || '未分类';
            }

            function updateAlbumLabels() {
                $('#current-album').text(albumName());
                $('#album-toggle').attr('aria-label', `选择相册，当前${albumName()}`);
                $('#image-upload').attr('title', `上传到${albumName()}`).find('span').text(`上传到${albumName()}`);
            }

            function hasFilters() {
                return Boolean(filters.keyword || filters.permission !== 'all');
            }

            function appendImages(images) {
                const template = document.getElementById('images-item-tpl');
                for (const image of images) {
                    const card = $(template.content.firstElementChild.cloneNode(true))
                        .attr('data-id', image.id).data('json', image);
                    card.find('img').attr({
                        src: image.thumb_url, 'data-original': image.url,
                        width: image.width, height: image.height,
                    });
                    card.find('.date').attr('title', image.human_date).text(image.date);
                    setImageName(card, image.filename);
                    $photos.append(card);
                }
                ds.setSelectables($photos.find(IMAGES_ITEM));
                bindOperates();
            }

            async function fetchImages({replace = false, preservePosition = false} = {}) {
                if (imageRequest && !replace) return false;
                imageRequest?.abort();
                const request = new AbortController();
                imageRequest = request;
                const range = {...filters, album_id: selectedAlbum.id};
                const firstPage = replace ? 1 : page + 1;
                const targetPage = preservePosition ? Math.max(1, page) : firstPage;
                const images = [];
                let result;
                $('#images-loading').prop('hidden', false);
                $('#images-more').prop('hidden', true);
                try {
                    for (let current = firstPage; current <= targetPage; current++) {
                        const {data} = await axios.get('{{ route('user.images') }}', {
                            params: {...range, page: current},
                            signal: request.signal,
                        });
                        if (request.signal.aborted) return false;
                        if (!data.status) throw new Error(data.message);
                        result = data.data.images;
                        images.push(...result.data);
                        if (current >= result.last_page) break;
                    }
                    page = result.current_page;
                    lastPage = result.last_page;
                    if (replace) {
                        const top = preservePosition ? $scroll.scrollTop() : 0;
                        const selected = preservePosition ? ds.getSelection().map(card => card.dataset.id) : [];
                        ds.clearSelection();
                        destroyGrid();
                        $photos.empty();
                        appendImages(images);
                        if (selected.length) ds.setSelection($photos.children().filter((_, card) => selected.includes(card.dataset.id)));
                        $photos.off('jg.complete.galleryRefresh').one('jg.complete.galleryRefresh', () => $scroll.scrollTop(top));
                        updateGrid();
                        if (!$photos.children().length) $photos.off('jg.complete.galleryRefresh');
                    } else if (images.length) {
                        appendImages(images);
                        $photos.justifiedGallery('norewind');
                        viewer.update();
                    }
                    const empty = $photos.children(IMAGES_ITEM).length === 0;
                    $('#image-empty').prop('hidden', !empty).find('p')
                        .text(hasFilters() ? '没有符合筛选条件的图片' : '这里还没有图片');
                    $('#image-empty .image-clear-filters').prop('hidden', !hasFilters());
                    return true;
                } catch (error) {
                    if (!request.signal.aborted) {
                        toastr.error(error.response?.data?.message || error.message || '图片加载失败');
                        $('#images-more').text('重试').prop('hidden', false).data('retry', {replace, preservePosition});
                    }
                    return false;
                } finally {
                    if (imageRequest === request) {
                        imageRequest = null;
                        $('#images-loading').prop('hidden', true);
                        if (!$('#images-more').data('retry')) $('#images-more').text('加载更多').prop('hidden', page >= lastPage);
                    }
                }
            }

            const resetImages = (changes) => {
                Object.assign(filters, changes);
                $('#image-upload-notice, #image-empty').prop('hidden', true);
                $('#images-more').removeData('retry');
                mobileSelecting = false;
                ds.clearSelection();
                bindOperates();
                destroyGrid();
                $photos.empty();
                $scroll.scrollTop(0);
                page = 0;
                lastPage = 1;
                fetchImages({replace: true});
            }

            function changeAlbum(album) {
                clearTimeout(uploadRefreshTimer);
                uploadIds.clear();
                selectedAlbum = album;
                updateAlbumLabels();
                resetImages();
            }

            const getAlbums = ({title = '我的相册', trigger, moveSelection = null} = {}) => {
                let content = $('#albums-container-tpl').html();
                drawer.open(title, content, function () {
                    let $albums = $('#albums-container');
                    $albums.find('.album-uncategorized .album-select').attr('aria-pressed', String(!selectedAlbum.id));
                    $('#album-create-toggle').prop('hidden', Boolean(moveSelection)).attr('aria-expanded', 'false')
                        .off('click').on('click', function () {
                            $('#album-add').toggleClass('hidden');
                            const expanded = !$('#album-add').hasClass('hidden');
                            $(this).attr('aria-expanded', expanded.toString());
                            if (expanded) $('#album-add input').trigger('focus');
                        });
                    const CREATE_ID = '#album-add';
                    const UPDATE_ID = '#album-edit';
                    albumsInfinite = utils.infiniteScroll('#drawer-content', {
                        url: '{{ route('user.albums') }}',
                        success: function (response) {
                            if (!response.status) {
                                return toastr.error(response.message);
                            }

                            let albums = response.data.albums.data;
                            if (albums.length <= 0 || response.data.albums.current_page === response.data.albums.last_page) {
                                this.finished = true;
                            }

                            for (const album of albums) {
                                const item = $($('#albums-item-tpl').html()).attr({'data-id': album.id, title: album.intro}).data('json', album);
                                item.find('.name').text(album.name);
                                item.find('.album-count').text(album.image_num + ' 张');
                                item.find('.album-select').attr('aria-pressed', String(album.id === selectedAlbum.id));
                                if (moveSelection) item.find('.album-actions').prop('hidden', true);
                                $albums.append(item);
                            }
                        }
                    });

                    $albums.on('click', '.album-select', function () {
                        const album = $(this).closest(ALBUM_ITEM).data('json') || {};
                        if (moveSelection) {
                            axios.put('{{ route('user.images.movement') }}', {
                                selected: moveSelection,
                                id: album.id ?? null,
                                album_id: selectedAlbum.id ?? null,
                            }).then(({data}) => {
                                if (!data.status) return toastr.warning(data.message);
                                drawer.close();
                                resetImages();
                                restoreFocus(trigger);
                                toastr.success(data.message);
                            }).catch(() => toastr.error('移动失败，请重试'));
                            return;
                        }
                        if (selectedAlbum.id !== album.id) {
                            changeAlbum(album);
                        }
                        drawer.close();
                    });

                    const resetAlbums = () => {
                        $albums.find(ALBUM_ITEM).not('.album-uncategorized').remove();
                        $albums.find(CREATE_ID).addClass('hidden');
                        $albums.find(UPDATE_ID).remove();
                        $('#album-create-toggle').attr('aria-expanded', 'false').trigger('focus');
                        albumsInfinite.refresh({page: 1});
                    }

                    $albums.off('click', '.update').on('click', '.update', function (e) {
                        e.stopPropagation();
                        let selectedId = $albums.find(UPDATE_ID).data('id');
                        let $item = $(this).closest(ALBUM_ITEM);
                        $albums.find(UPDATE_ID).remove();
                        if (selectedId !== $item.data('id')) {
                            const edit = $($('#album-update-tpl').html().replace(/__id__/g, $item.data('id')));
                            edit.find('input').val($item.find('.name').text());
                            edit.find('textarea').val($item.attr('title'));
                            $item.after(edit);
                            edit.find('input').trigger('focus');
                        }
                    });

                    $albums.off('click', '.delete').on('click', '.delete', function (e) {
                        e.stopPropagation();
                        Swal.fire({
                            title: '确认删除该相册?',
                            text: "删除后相册中的图片将会被移出。",
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                            confirmButtonText: '确认',
                        }).then((result) => {
                            if (result.isConfirmed) {
                                let id = $(this).closest(ALBUM_ITEM).data('id');
                                axios.delete(`/user/albums/${id}`).then(response => {
                                    if (response.data.status) {
                                        if (id === selectedAlbum.id) {
                                            changeAlbum({});
                                        }
                                        drawer.close();
                                    } else {
                                        toastr.error(response.data.message);
                                    }
                                });
                            }
                        })
                    });

                    // confirm create
                    $albums.off('submit', CREATE_ID + ' form').on('submit', CREATE_ID + ' form', function (e) {
                        e.preventDefault();
                        let $form = $(this);
                        axios.post($form.attr('action'), $form.serialize()).then(response => {
                            let $errorMessage = $albums.find(CREATE_ID + ' .error-message').html('').hide();
                            if (response.data.status) {
                                $form.get(0).reset();
                                resetAlbums()
                            } else {
                                $errorMessage.text(response.data.message).show();
                            }
                        });
                    });

                    // confirm update
                    $albums.off('submit', UPDATE_ID + ' form').on('submit', UPDATE_ID + ' form', function (e) {
                        e.preventDefault();
                        let $form = $(this);
                        axios.put($form.attr('action'), $form.serialize()).then(response => {
                            let $errorMessage = $albums.find(UPDATE_ID + ' .error-message').html('').hide();
                            if (response.data.status) {
                                let $editContainer = $(this).closest(UPDATE_ID);
                                const album = $albums.find(`>[data-id=${$editContainer.data('id')}]`);
                                const data = album.data('json');
                                data.name = $form.find('input').val();
                                data.intro = $form.find('textarea').val();
                                album.attr('title', data.intro).find('.name').text(data.name);
                                if (data.id === selectedAlbum.id) {
                                    selectedAlbum = data;
                                    updateAlbumLabels();
                                }
                                $editContainer.remove();
                                album.find('.update').trigger('focus');
                            } else {
                                $errorMessage.text(response.data.message).show();
                            }
                        });
                    });
                }, trigger);
            }

            function applyFilters(changes) {
                resetImages(changes);
                $('#image-order-value').text(orderLabels[filters.order]);
                $('.image-order-option').each(function () {
                    this.setAttribute('aria-pressed', String(this.dataset.imageOrder === filters.order));
                });
                $('#image-permission-value').text(permissionLabels[filters.permission]);
                $('#image-filter-toggle').toggleClass('header-button-accent', hasFilters() || filters.order !== 'newest');
            }

            const setOrderBy = function (sort) {
                applyFilters({order: sort});
            };

            const setPermission = function (permission) {
                applyFilters({permission});
            };

            $('#album-toggle').on('click', function () { getAlbums({trigger: this}); });
            $('#images-search').on('submit', function (event) {
                event.preventDefault();
                applyFilters({keyword: $('#search').val().trim()});
            });
            $('#search').on('search', function () {
                if (!this.value && filters.keyword) applyFilters({keyword: ''});
            });
            $('#image-filter-toggle').on('click', function () {
                drawer.open('筛选图片', $('#image-filters-tpl').html(), () => {
                    const form = document.getElementById('image-filters');
                    form.elements.order.value = filters.order;
                    form.elements.permission.value = filters.permission;
                    form.addEventListener('submit', event => {
                        event.preventDefault();
                        applyFilters({order: form.elements.order.value, permission: form.elements.permission.value});
                        drawer.close();
                    });
                }, this);
            });
            $('.image-clear-filters').on('click', () => {
                $('#search').val('');
                applyFilters({permission: 'all', keyword: ''});
                restoreFocus(document.getElementById('search'));
            });
            $drawer.on('keydown', function (event) {
                if (Swal.isVisible()) return;
                if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopPropagation();
                    drawer.close();
                    return;
                }
                if (event.key !== 'Tab') return;
                const focusable = [...this.querySelectorAll('button:not(:disabled), a[href], input, select, textarea')]
                    .filter(element => element.getClientRects().length && element.tabIndex >= 0);
                if (event.shiftKey && document.activeElement === focusable[0]) {
                    event.preventDefault();
                    focusable.at(-1)?.focus();
                } else if (!event.shiftKey && document.activeElement === focusable.at(-1)) {
                    event.preventDefault();
                    focusable[0]?.focus();
                }
            });
            $photos.on('click', '.image-mask', function () {
                if (mobileViewport.matches && mobileSelecting) {
                    ds.toggleSelection([this.closest(IMAGES_ITEM)]);
                    return;
                }
                openPreview(this.closest(IMAGES_ITEM), this);
            });

            function openPreview(card, trigger) {
                previewTrigger = trigger;
                viewer.view($photos.children(IMAGES_ITEM).index(card));
            }

            async function writeClipboard(text) {
                if (navigator.clipboard) {
                    try {
                        await navigator.clipboard.writeText(text);
                        return;
                    } catch {
                        // Browsers can deny the clipboard API while allowing a click-initiated copy.
                    }
                }
                if (!ClipboardJS.isSupported('copy')) throw new Error('复制失败');
                const trigger = document.activeElement;
                const container = trigger.closest('[role=dialog], dialog') || document.body;
                const field = document.createElement('textarea');
                field.value = text;
                field.readOnly = true;
                field.tabIndex = -1;
                field.style.cssText = 'position:fixed; inset:0 auto auto 0; opacity:0; pointer-events:none';
                container.append(field);
                try {
                    field.focus({preventScroll: true});
                    field.select();
                    field.setSelectionRange(0, field.value.length);
                    if (!document.execCommand('copy')) throw new Error('复制失败');
                } finally {
                    field.remove();
                    trigger.focus({preventScroll: true});
                }
            }

            function copyDirectLink(card) {
                if (!card) return;
                return writeClipboard($(card).data('json').url)
                    .then(() => toastr.success('已复制直链'))
                    .catch(() => toastr.error('复制失败'));
            }

            $(document).keydown(e => {
                if ($scroll.closest('[inert]').length || viewer.isShown || Swal.isVisible() || document.querySelector('dialog[open], .vi-dialog[aria-modal=true]:not([inert])')) return;
                if (e.key === 'Escape' && mobileSelecting) {
                    cancelSelection();
                }
                if (e.key?.toLowerCase() === 'a' && (e.altKey || e.metaKey) && !$(e.target).closest('input, textarea, select, [contenteditable=true]').length) {
                    e.preventDefault();
                    ds.setSelection($(IMAGES_ITEM));
                }
            });

            $('#images-more').on('click', function () {
                const retry = $(this).data('retry');
                $(this).removeData('retry');
                fetchImages(retry);
            });
            $scroll.on('scroll', function () {
                if (page < lastPage && !$('#images-more').data('retry') && this.scrollTop + this.clientHeight >= this.scrollHeight - 40) fetchImages();
            });

            $('#image-upload').on('click', function () {
                const workspace = document.querySelector('[data-upload-workspace="embedded"]')?.uploadWorkspace;
                workspace?.open({albumId: Number(selectedAlbum.id || 0), albumName: albumName(), trigger: this});
            });
            document.addEventListener('vanillaimage:upload-success', ({detail}) => {
                if (detail.albumId !== Number(selectedAlbum.id || 0)) return;
                const albumId = selectedAlbum.id;
                uploadIds.add(String(detail.image.id));
                clearTimeout(uploadRefreshTimer);
                uploadRefreshTimer = setTimeout(async () => {
                    const completed = [...uploadIds];
                    uploadIds.clear();
                    if (!await fetchImages({replace: true, preservePosition: true}) || albumId !== selectedAlbum.id) return;
                    const displayed = new Set($photos.children(IMAGES_ITEM).map((_, card) => card.dataset.id).get());
                    const hidden = hasFilters() && completed.some(id => !displayed.has(id));
                    $('#image-upload-notice').prop('hidden', !hidden).find('p').text(page >= lastPage
                        ? '上传完成，部分新图片被当前筛选隐藏。'
                        : '上传完成。当前筛选可能隐藏新图片。');
                }, 220);
            });
        </script>
        <script>
            const marquee = document.createElement('div');
            marquee.className = 'image-marquee';
            const ds = new DragSelect({
                area: $scroll.get(0),
                draggability: false,
                keyboardDrag: false,
                selector: marquee,
                selectorAreaClass: 'image-marquee-area',
            });

            const bindOperates = () => {
                const selected = ds.getSelection();
                $workbench.toggleClass('has-selection', selected.length > 0)
                    .toggleClass('is-selecting', mobileSelecting);
                $('.image-selection-count').text(`已选 ${selected.length} 张`);
                $('#image-select-toggle').attr('aria-pressed', String(mobileSelecting)).text(mobileSelecting ? '取消' : '选择');
                $('#image-selection-more').prop('disabled', !selected.length);
                $workbench.find('[data-operate]').prop('hidden', true);
                $photos.find('.image-selector').attr('aria-pressed', 'false');
                $(selected).find('.image-selector').attr('aria-pressed', 'true');
                $photos.children(IMAGES_ITEM).each(function () {
                    const $card = $(this);
                    const filename = $card.data('json').filename;
                    const mask = $card.find('.image-mask');
                    if (mobileSelecting) {
                        mask.attr({'aria-label': `选择图片 ${filename}`, 'aria-pressed': String(selected.includes(this))});
                    } else {
                        mask.removeAttr('aria-pressed').attr('aria-label', `预览原图 ${filename} ${$card.find('.date').text()}`);
                    }
                });
                let operates = [];
                if (selected.length === 1) {
                    operates = ['copy-url', 'preview', 'copy', 'copies', 'open', 'movements', 'permission', 'detail', 'rename', 'delete'];
                }
                if (selected.length > 1) {
                    operates = ['movements', 'permission', 'delete'];
                }
                if (selected.length && selectedAlbum.id !== undefined) {
                    operates.push('remove');
                }
                if (operates.length) $workbench.find(operates.map(item => `[data-operate=${item}]`).join(',')).prop('hidden', false);
            };

            function cancelSelection() {
                mobileSelecting = false;
                ds.clearSelection();
                bindOperates();
                restoreFocus(null);
            }

            $('#image-deselect').on('click', cancelSelection);
            $('#image-select-toggle').on('click', () => {
                if (mobileSelecting) return cancelSelection();
                mobileSelecting = true;
                bindOperates();
            });
            $('#image-selection-more').on('click', function () {
                drawer.open('图片操作', $('#image-selection-menu-tpl').html(), bindOperates, this);
            });

            const scroll = $scroll.get(0);
            let gesture = null;
            let suppressClick = false;
            let longPress = null;
            let touchSelected = false;
            let handledTouchUntil = 0;

            function clearLongPress() {
                clearTimeout(longPress?.timer);
                longPress = null;
            }

            scroll.addEventListener('touchstart', event => {
                event.stopPropagation();
                clearLongPress();
                touchSelected = false;
                const item = event.target.closest(IMAGES_ITEM);
                if (!item || event.touches.length !== 1 || event.target.closest('.image-selector') || mobileSelecting) return;
                const {clientX, clientY} = event.touches[0];
                longPress = {clientX, clientY, timer: setTimeout(() => {
                    handledTouchUntil = Date.now() + 750;
                    touchSelected = true;
                    if (mobileViewport.matches) mobileSelecting = true;
                    ds.addSelection([item]);
                    bindOperates();
                    clearLongPress();
                }, 500)};
            }, {capture: true, passive: true});
            scroll.addEventListener('touchmove', event => {
                if (!longPress) return;
                const {clientX, clientY} = event.touches[0];
                if (Math.hypot(clientX - longPress.clientX, clientY - longPress.clientY) >= 8) clearLongPress();
            }, {capture: true, passive: true});
            function endTouch() {
                if (touchSelected) handledTouchUntil = Date.now() + 500;
                touchSelected = false;
                clearLongPress();
            }
            scroll.addEventListener('touchend', endTouch, {capture: true, passive: true});
            scroll.addEventListener('touchcancel', endTouch, {capture: true, passive: true});
            scroll.addEventListener('contextmenu', event => {
                if (longPress || touchSelected || Date.now() < handledTouchUntil) {
                    event.preventDefault();
                    event.stopPropagation();
                }
            }, true);
            scroll.addEventListener('mousedown', event => {
                suppressClick = false;
                if (event.button !== 0 || mobileViewport.matches || Date.now() < handledTouchUntil || event.target.closest('.image-selector, #images-more')) {
                    event.stopPropagation();
                    return;
                }

                gesture = {
                    x: event.clientX,
                    y: event.clientY,
                    selection: event.target.closest(IMAGES_ITEM) ? ds.getSelection() : null,
                    dragged: false,
                };
            }, true);
            ds.subscribe('Interaction:update', ({event}) => {
                if (gesture && event && Math.hypot(event.clientX - gesture.x, event.clientY - gesture.y) >= 5) {
                    gesture.dragged = true;
                    marquee.classList.add('is-dragging');
                }
            });
            ds.subscribe('Interaction:end', () => {
                if (!gesture) return;
                suppressClick = gesture.dragged;
                if (!gesture.dragged && gesture.selection) {
                    ds.setSelection(gesture.selection);
                }
                gesture = null;
                marquee.classList.remove('is-dragging');
            });
            scroll.addEventListener('click', event => {
                if ((suppressClick || Date.now() < handledTouchUntil) && event.detail > 0) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                if (!event.defaultPrevented && event.target.matches('.images-item img')) {
                    previewTrigger = event.target.closest(IMAGES_ITEM).querySelector('.image-mask');
                }
                suppressClick = false;
            }, true);
            ds.subscribe('elementselect', _ => bindOperates());
            ds.subscribe('elementunselect', _ => bindOperates());

            $photos.on('click', '.image-selector', function (event) {
                event.stopPropagation();
                ds.toggleSelection([this.closest(IMAGES_ITEM)]);
                bindOperates();
            });
            mobileViewport.addEventListener('change', ({matches}) => {
                gridConfigs.rowHeight = matches ? 104 : 180;
                mobileSelecting = matches && ds.getSelection().length > 0;
                if ($drawer.hasClass('is-open')) document.querySelector('.workspace-sidebar').inert = true;
                bindOperates();
                updateGrid();
            });
        </script>
        <script>
            context.init({
                fadeSpeed: 100,
                filter: function ($obj) {},
                above: 'auto',
                preventDoubleContext: true,
                compress: false
            });

            new ClipboardJS('.dropdown-menu li a.copy', {
                text: function(trigger) {
                    return $(trigger).data('copy-value');
                }
            }).on('success', _ => {
                toastr.success('复制成功');
            }).on('error', _ => {
                toastr.warning('复制失败')
            });

            const methods = {
                movements(trigger) {
                    const moveSelection = ds.getSelection().map(item => $(item).data('id'));
                    getAlbums({title: `移动 ${moveSelection.length} 张图片至`, trigger, moveSelection});
                },
                remove() {
                    let selected = ds.getSelection().map(item => $(item).data('id'));
                    axios.put('{{ route('user.images.movement') }}', {
                        selected: selected,
                        album_id: selectedAlbum.id || null, // 原相册ID
                        id: null,
                    }).then(response => {
                        if (response.data.status) {
                            drawer.close();
                            resetImages();
                            toastr.success(response.data.message);
                        } else {
                            toastr.warning(response.data.message);
                        }
                    }).catch(() => toastr.error('移出失败，请重试'));
                },
                permission() {
                    Swal.fire({
                        title: '选择一个权限',
                        text: '选择公开将会出现在画廊中(若平台开启了画廊)',
                        input: 'select',
                        inputOptions: {
                            public: '公开',
                            private: '私有',
                        },
                        confirmButtonText: '确认设置',
                        inputPlaceholder: '请选择一个权限',
                        showCancelButton: true,
                        inputValidator: (value) => {
                            return new Promise((resolve) => {
                                if (value === '') {
                                    resolve('请选择正确的权限')
                                } else {
                                    resolve();
                                }
                            })
                        }
                    }).then(result => {
                        if (result.isConfirmed) {
                            let selected = ds.getSelection().map(item => $(item).data('id'));
                            axios.put('{{ route('user.images.permission') }}', {
                                ids: selected,
                                permission: result.value,
                            }).then(response => {
                                if (response.data.status) {
                                    if (filters.permission !== 'all') resetImages();
                                    else cancelSelection();
                                    toastr.success(response.data.message);
                                } else {
                                    toastr.warning(response.data.message);
                                }
                            }).catch(() => toastr.error('设置权限失败，请重试'));
                        }
                    });
                },
                rename(e) {
                    let item = $(e).data('json');
                    Swal.fire({
                        title: '请输入图片名称',
                        input: 'text',
                        inputValue: item.filename,
                        inputAttributes: {autocapitalize: 'off', maxlength: '50'},
                        showCancelButton: true,
                        confirmButtonText: '确认',
                        showLoaderOnConfirm: true,
                        preConfirm: (value) => {
                            return axios.put('{{ route('user.images.rename') }}', {
                                id: item.id,
                                name: value,
                            }).then(response => {
                                if (! response.data.status) {
                                    Swal.showValidationMessage(window.viEscapeHtml(response.data.message));
                                    return false;
                                }
                                return response.data;
                            }).catch(() => {
                                Swal.showValidationMessage('服务异常，请稍后重试。');
                                return false;
                            });
                        },
                        allowOutsideClick: () => !Swal.isLoading()
                    }).then((result) => {
                        if (result.isConfirmed) {
                            item.filename = result.value.data.filename;
                            setImageName($(e), item.filename);
                            $(e).data('json', item);
                            toastr.success(result.value.message);
                        }
                    })
                },
                delete() {
                    Swal.fire({
                        title: '确认要删除选中的图片？',
                        text: "删除后不可恢复，记录和文件同时删除",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: '确认删除',
                        cancelButtonText: '取消',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            let selected = ds.getSelection().map(item => $(item).data('id'));
                            axios.delete('{{ route('user.images.delete') }}', {
                                data: selected,
                            }).then(response => {
                                if (response.data.status) {
                                    const size = ds.getSelection().reduce((total, item) => total + Number($(item).data('json').size), 0);
                                    utils.setCapacityProgress(-size);
                                    resetImages();
                                    restoreFocus(null);
                                    toastr.success(response.data.message);
                                } else {
                                    toastr.warning(response.data.message);
                                }
                            }).catch(() => toastr.error('删除失败，请重试'));
                        }
                    });
                },
                detail(e, trigger) {
                    let item = $(e).data('json');
                    axios.get(`/user/images/${item.id}`).then(response => {
                        if (response.data.status) {
                            let image = response.data.data.image;
                            let content = $('#image-detail-tpl').html()
                                .replace(/__album_name__/g, () => window.viEscapeHtml(image.album ? image.album.name : '未分类'))
                                .replace(/__strategy_name__/g, () => window.viEscapeHtml(image.strategy ? image.strategy.name : '-'))
                                .replace(/__filename__/g, () => window.viEscapeHtml(image.filename))
                                .replace(/__origin_name__/g, () => window.viEscapeHtml(image.origin_name))
                                .replace(/__size__/g, utils.formatSize(image.size * 1024))
                                .replace(/__mimetype__/g, () => window.viEscapeHtml(image.mimetype))
                                .replace(/__width__/g, image.width)
                                .replace(/__height__/g, image.height)
                                .replace(/__md5__/g, () => window.viEscapeHtml(image.md5))
                                .replace(/__sha1__/g, () => window.viEscapeHtml(image.sha1))
                                .replace(/__permission__/g, image.permission === 1 ? '公开' : '私有')
                                .replace(/__uploaded_ip__/g, () => window.viEscapeHtml(image.uploaded_ip))
                                .replace(/__created_at__/g, () => window.viEscapeHtml(image.created_at))
                            drawer.open(item.filename, content, null, trigger);
                        } else {
                            toastr.error(response.data.message);
                        }
                    }).catch(() => toastr.error('图片详情加载失败，请重试'));
                }
            };
            // right click actions
            const actions = {
                copyUrl: {
                    text: '复制直链',
                    action: copyDirectLink,
                    visible: () => ds.getSelection().length === 1,
                },
                copy: {
                    text: '复制图片',
                    action: e => {
                        let src = $(e).data('json').url;
                        CopyImageClipboard.copyImageToClipboard(src).then(() => {
                            toastr.success('复制成功')
                        }).catch(e => {
                            toastr.warning('复制失败, ' + e.message)
                        });
                    },
                    visible: () => ds.getSelection().length === 1,
                },
                refresh: {text: '刷新', action: _ => resetImages()},
                rename: {
                    text: '重命名',
                    visible: () => ds.getSelection().length === 1,
                    action: e => methods.rename(e),
                },
                open: {
                    text: '新窗口打开',
                    action: e => window.open($(e).data('json').url),
                    visible: () => ds.getSelection().length === 1,
                },
                copies: {
                    text: '复制链接',
                    subMenu: [
                        {
                            text: 'Url',
                            classes: ['copy'],
                            attributes: {"data-link-type": "url"},
                        },
                        {
                            text: 'Html',
                            classes: ['copy'],
                            attributes: {"data-link-type": "html"},
                        },
                        {
                            text: 'BBCode',
                            classes: ['copy'],
                            attributes: {"data-link-type": "bbcode"},
                        },
                        {
                            text: 'Markdown',
                            classes: ['copy'],
                            attributes: {"data-link-type": "markdown"},
                        },
                        {
                            text: 'Markdown with link',
                            classes: ['copy'],
                            attributes: {"data-link-type": "markdown_with_link"},
                        },
                        {
                            text: 'Thumbnail url',
                            classes: ['copy'],
                            attributes: {"data-link-type": "thumbnail_url"},
                        },
                    ],
                    visible: () => ds.getSelection().length === 1,
                },
                movements: {
                    text: '移动到相册',
                    action: card => methods.movements(card.querySelector('.image-selector')),
                },
                remove: {
                    text: '移出当前相册',
                    action: _ => methods.remove(),
                    visible: _ => selectedAlbum.id !== undefined,
                },
                detail: {
                    text: '详细信息',
                    visible: () => ds.getSelection().length === 1,
                    action: card => methods.detail(card, card.querySelector('.image-selector')),
                },
                delete: {
                    text: '删除',
                    action: _ => methods.delete(),
                },
                permission: {
                    text: '设置权限',
                    action: _ => methods.permission(),
                },
            };
            // right click 'images scroll' container
            context.attach(IMAGES_SCROLL, {
                data: [actions.refresh],
                beforeOpen: () => ds.clearSelection(),
            });
            // right click image
            context.attach(IMAGES_ITEM, {
                data: [
                    {header: '图片操作'},
                    actions.refresh,
                    actions.copyUrl,
                    actions.copy,
                    actions.copies,
                    actions.open,
                    actions.movements,
                    actions.remove,
                    actions.permission,
                    actions.detail,
                    {divider: true},
                    actions.rename,
                    actions.delete,
                ],
                beforeOpen: function (item) {
                    // 选中当前项目
                    if (ds.getSelection().length <= 1) ds.clearSelection();
                    ds.addSelection($(item));
                },
                afterOpen: function (item, dropdown) {
                    let data = $(item).data('json');
                    // 追加链接
                    $(dropdown).find('a.copy').each(function () {
                        $(this).data('copy-value', data.links[$(this).data('link-type')])
                    });
                }
            });
            // the operates functions
            $workbench.on('click', '[data-operate]', function () {
                let operate = $(this).data('operate');
                let selected = ds.getSelection();
                let trigger = this;

                if (selected.length === 0 && operate !== 'refresh') {
                    return false;
                }

                if (this.closest('#drawer')) {
                    trigger = drawer.trigger;
                    drawer.close();
                }

                switch (operate) {
                    case 'preview':
                        openPreview(selected[0], this.closest('.vi-dropdown')?.querySelector('[aria-expanded]') ?? this);
                        break;
                    case 'copy-url':
                        copyDirectLink(selected[0]);
                        break;
                    case 'copy':
                        actions.copy.action(selected[0]);
                        break;
                    case 'open':
                        actions.open.action(selected[0]);
                        break;
                    case 'copies': {
                        const formats = Object.fromEntries(actions.copies.subMenu.map((format) =>
                            [format.attributes['data-link-type'], format.text]));
                        Swal.fire({title: '复制链接', input: 'select', inputOptions: formats, confirmButtonText: '复制',
                            preConfirm: (value) => writeClipboard($(selected[0]).data('json').links[value])
                                .catch(() => { Swal.showValidationMessage('复制失败'); }),
                        }).then((result) => { if (result.isConfirmed) toastr.success('复制成功'); });
                        break;
                    }
                    case 'refresh': // 刷新
                        resetImages();
                        break;
                    case 'movements': // 移动到相册
                        methods.movements(trigger);
                        break;
                    case 'remove': // 移出当前相册
                        methods.remove();
                        break;
                    case 'rename': // 重命名
                        methods.rename(selected[0]);
                        break;
                    case 'permission': // 设置权限
                        methods.permission();
                        break;
                    case 'detail':
                        methods.detail(selected[0], trigger);
                        break;
                    case 'delete': // 删除
                        methods.delete();
                        break;
                }
            });
            fetchImages({replace: true});
        </script>
    @endpush
</x-app-layout>

@section('title', '我的图片')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/justified-gallery/justifiedGallery.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/viewer-js/viewer.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/context-js/context-js.css') }}">
@endpush

<x-app-layout>
    <div class="image-workbench">
        <div class="image-toolbar" aria-label="图片工具栏">
            <div class="space-x-2 flex justify-between items-center">
                <button type="button" class="header-button" id="album-toggle" aria-controls="drawer" aria-expanded="false" onclick="getAlbums({trigger: this})"><i class="fas fa-folder-open" aria-hidden="true"></i> <span id="current-album">全部相册</span></button>
                <div class="image-actions-desktop">
                    <a data-operate="movements" class="hidden text-sm py-2 px-3 hover:bg-gray-100 rounded text-gray-800" href="javascript:void(0)">移动到相册</a>
                    <a data-operate="remove" class="hidden text-sm py-2 px-3 hover:bg-gray-100 rounded text-gray-800" href="javascript:void(0)">移出当前相册</a>
                    <a data-operate="permission" class="hidden text-sm py-2 px-3 hover:bg-gray-100 rounded text-gray-800" href="javascript:void(0)">设置权限</a>
                    <a data-operate="detail" class="hidden text-sm py-2 px-3 hover:bg-gray-100 rounded text-gray-800" href="javascript:void(0)">详细信息</a>
                    <a data-operate="rename" class="hidden text-sm py-2 px-3 hover:bg-gray-100 rounded text-gray-800" href="javascript:void(0)">重命名</a>
                    <a data-operate="delete" class="hidden text-sm py-2 px-3 hover:bg-gray-100 rounded text-gray-800" href="javascript:void(0)">删除</a>
                </div>
                <div>
                    <x-dropdown direction="right">
                        <x-slot name="trigger">
                            <button type="button" class="icon-button" aria-label="图片操作"><i class="fas fa-ellipsis-h" aria-hidden="true"></i></button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link data-operate="preview" class="hidden" href="javascript:void(0)">预览原图</x-dropdown-link>
                            <x-dropdown-link data-operate="copy" class="hidden" href="javascript:void(0)">复制图片</x-dropdown-link>
                            <x-dropdown-link data-operate="copies" class="hidden" href="javascript:void(0)">复制链接</x-dropdown-link>
                            <x-dropdown-link data-operate="open" class="hidden" href="javascript:void(0)">新窗口打开</x-dropdown-link>
                            <x-dropdown-link data-operate="refresh" href="javascript:void(0)" @click="open = false">刷新</x-dropdown-link>
                            <x-dropdown-link data-operate="movements" class="hidden" href="javascript:void(0)" @click="open = false">移动到相册</x-dropdown-link>
                            <x-dropdown-link data-operate="remove" class="hidden" href="javascript:void(0)" @click="open = false">移出当前相册</x-dropdown-link>
                            <x-dropdown-link data-operate="permission" class="hidden" href="javascript:void(0)" @click="open = false">设置权限</x-dropdown-link>
                            <x-dropdown-link data-operate="detail" class="hidden" href="javascript:void(0)" @click="open = false">详细信息</x-dropdown-link>
                            <x-dropdown-link data-operate="rename" class="hidden" href="javascript:void(0)" @click="open = false">重命名</x-dropdown-link>
                            <x-dropdown-link data-operate="delete" class="hidden" href="javascript:void(0)" @click="open = false">删除</x-dropdown-link>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>
            <div class="flex space-x-2 items-center">
                <form id="images-search" role="search"><input type="search" id="search" aria-label="搜索我的图片" placeholder="搜索图片"></form>
                <x-dropdown direction="left">
                    <x-slot name="trigger">
                        <button id="order" type="button" class="header-button" aria-labelledby="image-order-label image-order-value">
                            <span id="image-order-label" class="sr-only">图片排序</span>
                            <span id="image-order-value">最新</span>
                            <i class="fas fa-sort-alpha-up text-blue-500"></i>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link href="javascript:void(0)" @click="setOrderBy('newest'); open = false">最新
                        </x-dropdown-link>
                        <x-dropdown-link href="javascript:void(0)" @click="setOrderBy('earliest'); open = false">最早
                        </x-dropdown-link>
                        <x-dropdown-link href="javascript:void(0)" @click="setOrderBy('utmost'); open = false">最大
                        </x-dropdown-link>
                        <x-dropdown-link href="javascript:void(0)" @click="setOrderBy('least'); open = false">最小
                        </x-dropdown-link>
                    </x-slot>
                </x-dropdown>
                <x-dropdown direction="left">
                    <x-slot name="trigger">
                        <button id="permission" type="button" class="header-button" aria-labelledby="image-permission-label image-permission-value">
                            <span id="image-permission-label" class="sr-only">筛选图片权限</span>
                            <span id="image-permission-value">全部</span>
                            <i class="fas fa-eye text-blue-500"></i>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link href="javascript:void(0)" @click="open = false; setPermission('all')">全部
                        </x-dropdown-link>
                        <x-dropdown-link href="javascript:void(0)" @click="open = false; setPermission('public')">公开
                        </x-dropdown-link>
                        <x-dropdown-link href="javascript:void(0)" @click="open = false; setPermission('private')">私有
                        </x-dropdown-link>
                    </x-slot>
                </x-dropdown>
            </div>
        </div>
        <div class="image-gallery">
            <div id="images-scroll" class="absolute inset-0 overflow-y-auto select-none">
                <div id="images-grid"></div>
                <div id="image-empty" class="vi-empty" role="status" hidden><span class="vi-empty-icon" aria-hidden="true"><i class="fas fa-inbox"></i></span><p></p></div>
            </div>
        </div>
        <div class="image-overlays">
            <div id="drawer-mask" class="absolute hidden inset-0" onclick="drawer.close()"></div>
            <aside id="drawer" class="image-drawer" aria-labelledby="drawer-title" inert>
                <div class="flex justify-between items-center text-md px-3 py-1 border-b">
                    <h2 id="drawer-title"></h2><button type="button" class="icon-button" id="album-create-toggle" aria-label="新建相册" aria-expanded="false" hidden><i class="fas fa-plus" aria-hidden="true"></i></button>
                    <button type="button" class="icon-button" id="drawer-close" aria-label="关闭侧栏" onclick="drawer.close()"><i class="fas fa-times" aria-hidden="true"></i></button>
                </div>
                <div id="drawer-content" class="overflow-y-auto"></div>
            </aside>
        </div>
    </div>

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
        <script src="{{ asset('js/clipboard/clipboard.min.js') }}"></script>
        <script>
            let gridConfigs = {
                rowHeight: matchMedia('(max-width: 767px)').matches ? 125 : 180,
                margins: 10,
                captions: false,
                border: 10,
                waitThumbnailsLoad: false,
            };

            let selectedAlbum = {}; // 选择的相册

            const HEADER_TITLE = '#header-title';
            const IMAGES_SCROLL = '#images-scroll';
            const IMAGES_GRID = '#images-grid';
            const IMAGES_ITEM = '.images-item';
            const ALBUM_ITEM = '.albums-item';

            const $headerTitle = $(HEADER_TITLE);
            const $photos = $(IMAGES_GRID);
            const $scroll = $(IMAGES_SCROLL);
            const $toolbar = $('.image-toolbar');
            const $drawer = $("#drawer");
            const $drawerMask = $('#drawer-mask');
            const viewer = new Viewer(document.getElementById('images-grid'), {url: 'data-original'});

            function setImageName(card, filename) {
                card.find('.image-selector').attr('aria-label', `选择图片 ${filename}`);
                card.find('.filename').attr('title', filename).text(filename);
                card.find('.image-mask').attr('aria-label', `预览原图 ${filename} ${card.find('.date').text()}`.trim());
                card.find('img').attr('alt', filename);
            }

            const drawer = {
                open(title, content, callback, trigger = document.activeElement) {
                    this.trigger = trigger.closest('.vi-dropdown')?.querySelector('[aria-expanded]') ?? trigger;
                    $toolbar.find('.vi-dropdown [aria-expanded=true]').each(function () {
                        this.closest('.vi-dropdown').dispatchEvent(new Event('close'));
                    });
                    $drawerMask.stop(true, true).fadeIn(120);
                    $drawer.addClass('is-open').prop('inert', false);
                    $('#album-toggle').attr('aria-expanded', 'true');
                    $('#drawer-close').trigger('focus');
                    $toolbar.add($scroll).prop('inert', true);
                    $drawer.find('#drawer-title').text(title);
                    $drawer.find('#drawer-content').html(content);
                    callback && callback();
                },
                close(callback) {
                    $drawerMask.stop(true, true).fadeOut(120);
                    $drawer.removeClass('is-open').prop('inert', true);
                    $toolbar.add($scroll).prop('inert', false);
                    $('#album-toggle').attr('aria-expanded', 'false');
                    $('#album-create-toggle').prop('hidden', true);
                    bindOperates();
                    if (this.trigger?.isConnected && this.trigger.getClientRects().length) {
                        this.trigger.focus();
                    } else {
                        $('#album-toggle').trigger('focus');
                    }
                    albumsInfinite && albumsInfinite.destroy();
                    callback && callback();
                },
                toggle(title, content, callback, trigger) {
                    if (!$drawer.hasClass('is-open')) {
                        this.open(title, content, callback, trigger);
                    } else {
                        this.close(callback);
                    }
                }
            }

            $photos.justifiedGallery(gridConfigs);

            let albumsInfinite = null;
            const imagesInfinite = utils.infiniteScroll(IMAGES_SCROLL, {
                url: '{{ route('user.images') }}',
                success: function (response) {
                    if (!response.status) {
                        return toastr.error(response.message);
                    }

                    let images = response.data.images.data;
                    if (images.length <= 0 || response.data.images.current_page === response.data.images.last_page) {
                        this.finished = true;
                    }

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
                    const empty = $photos.find(IMAGES_ITEM).length === 0;
                    $('#image-empty').prop('hidden', !empty).find('p')
                        .text($('#search').val() ? '没有符合搜索条件的图片' : '这里还没有图片');
                    $(IMAGES_SCROLL).find('.infinite-scroll').toggle(!empty);
                    ds.setSelectables($photos.find(IMAGES_ITEM));
                },
                complete: function () {
                    if ($photos.find(IMAGES_ITEM).length > 0) {
                        // 由于 justifiedGallery 创建后占高度(无论是否有内容或内容被清空)，导致加载过程中在没有数据的情况下高度被拉开
                        // 所以需要在重置前销毁，重置数据后重新构建 justifiedGallery
                        if ($photos.hasClass('reset')) {
                            $photos.justifiedGallery(gridConfigs).removeClass('reset');
                        }

                        $photos.justifiedGallery('norewind')
                        viewer.update();
                    } else {
                        // 没有任何数据时销毁 justifiedGallery
                        $photos.justifiedGallery('destroy')
                    }
                    $headerTitle.text('我的图片')
                }
            });

            const resetImages = (params) => {
                $('#image-empty').prop('hidden', true);
                $(IMAGES_SCROLL).find('.infinite-scroll').show();
                $photos.addClass('reset').html('').justifiedGallery('destroy');
                ds.clearSelection();
                params = $.extend({page: 1}, params)
                imagesInfinite.refresh(params);
            }

            const getAlbums = (options, callback) => {
                const title = options?.title || '我的相册';
                let content = $('#albums-container-tpl').html();
                drawer.toggle(title, content, function () {
                    let $albums = $('#albums-container');
                    $('#album-create-toggle').prop('hidden', false).attr('aria-expanded', 'false')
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
                                $albums.append(item);
                            }

                            callback && callback.call(this, $albums.get(0));
                        }
                    });

                    $albums.off('click', '.album-select').on('click', '.album-select', function () {
                        // 如果当前已经为选中状态则清除
                        const album = $(this).closest(ALBUM_ITEM).data('json');
                        if (selectedAlbum.id === album.id) {
                            selectedAlbum = {};
                        } else {
                            selectedAlbum = album;
                        }
                        $('#current-album').text(selectedAlbum.name || '全部相册');
                        resetImages({page: 1, album_id: selectedAlbum.id || null});
                        drawer.close();
                        ds.clearSelection();
                    });

                    const resetAlbums = () => {
                        $albums.find(ALBUM_ITEM).remove();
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
                                            selectedAlbum = {};
                                            $('#current-album').text('全部相册');
                                            resetImages({album_id: null});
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
                                if (data.id === selectedAlbum.id) $('#current-album').text(data.name);
                                $editContainer.remove();
                                album.find('.update').trigger('focus');
                            } else {
                                $errorMessage.text(response.data.message).show();
                            }
                        });
                    });
                }, options?.trigger);
            }

            const setOrderBy = function (sort) {
                resetImages({page: 1, order: sort})
                $('#image-order-value').text({newest: '最新', earliest: '最早', utmost: '最大', least: '最小'}[sort]);
            };

            const setPermission = function (permission) {
                resetImages({page: 1, permission: permission})
                $('#image-permission-value').text({public: '公开', private: '私有', all: '全部'}[permission]);
            };

            $('#images-search').on('submit', function (event) {
                event.preventDefault();
                resetImages({keyword: $('#search').val()});
            });
            $('.image-workbench').on('keydown', function (event) {
                if (event.key === 'Escape' && $drawer.hasClass('is-open') && !Swal.isVisible()) drawer.close();
            });
            $photos.on('click', '.image-mask', function () {
                $(this).siblings('img').trigger('click');
            });

            $(document).keydown(e => {
                if (e.keyCode === 65 && (e.altKey || e.metaKey) && !$scroll.prop('inert') && !$(e.target).is('input, textarea')) {
                    e.preventDefault();
                    ds.setSelection($(IMAGES_ITEM));
                }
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
                let selected = ds.getSelection();
                if (selected.length) {
                    $headerTitle.text(`已选择 ${selected.length} 张图片`);
                } else {
                    $headerTitle.text('我的图片');
                }
                $('.image-toolbar [data-operate]').hide();
                $photos.find('.image-selector').attr('aria-pressed', 'false');
                $(selected).find('.image-selector').attr('aria-pressed', 'true');
                let operates = [];
                if (selected.length === 0) {
                    operates = ['refresh'];
                }
                if (selected.length === 1) {
                    operates = ['refresh', 'preview', 'copy', 'copies', 'open', 'movements', 'permission', 'detail', 'rename', 'delete'];
                }
                if (selected.length > 1) {
                    operates = ['refresh', 'movements', 'permission', 'delete'];
                }
                if (selected.length && selectedAlbum.id !== undefined) {
                    operates.push('remove');
                }
                $(operates.map(item => `[data-operate=${item}]`).toString()).css('display', 'block');
            };

            const scroll = $scroll.get(0);
            let gesture = null;
            let suppressClick = false;

            // Keep touch scrolling and the explicit selection button independent of the marquee.
            scroll.addEventListener('touchstart', event => event.stopPropagation(), {capture: true, passive: true});
            scroll.addEventListener('mousedown', event => {
                suppressClick = false;
                if (event.button !== 0 || event.target.closest('.image-selector, .infinite-scroll span')) {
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
                if (suppressClick && event.detail > 0) {
                    event.preventDefault();
                    event.stopPropagation();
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
                    getAlbums({title: '选择相册', trigger}, e => {
                        let selected = ds.getSelection().map(item => $(item).data('id'));
                        $headerTitle.text(`移动 ${selected.length} 张图片至...`)
                        $(e).off('click', '.album-select').on('click', '.album-select', function () {
                            axios.put('{{ route('user.images.movement') }}', {
                                selected: selected,
                                id: $(this).closest(ALBUM_ITEM).data('id'),
                                album_id: selectedAlbum.id || 0,
                            }).then(response => {
                                if (response.data.status) {
                                    drawer.close();
                                    resetImages();
                                    toastr.success(response.data.message);
                                } else {
                                    toastr.warning(response.data.message);
                                }
                            })
                        });
                    });
                },
                remove() {
                    let selected = ds.getSelection().map(item => $(item).data('id'));
                    $headerTitle.text(`移出 ${selected.length} 张图片`)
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
                    });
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
                                    ds.clearSelection();
                                    toastr.success(response.data.message);
                                } else {
                                    toastr.warning(response.data.message);
                                }
                            });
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
                                    let size = 0;
                                    ds.getSelection().map(item => {
                                        size += $(item).data('json').size;
                                        $(item).remove();
                                    });
                                    utils.setCapacityProgress(-size);
                                    $headerTitle.text('我的图片');
                                    $photos.justifiedGallery(gridConfigs).removeClass('reset');
                                    toastr.success(response.data.message);
                                } else {
                                    toastr.warning(response.data.message);
                                }
                            });
                        }
                    });
                },
                detail(e, trigger) {
                    let item = $(e).data('json');
                    axios.get(`/user/images/${item.id}`).then(response => {
                        if (response.data.status) {
                            let image = response.data.data.image;
                            let content = $('#image-detail-tpl').html()
                                .replace(/__album_name__/g, () => window.viEscapeHtml(image.album ? image.album.name : '-'))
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
                    })
                }
            };
            // right click actions
            const actions = {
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
            $('.image-toolbar [data-operate]').click(function () {
                let operate = $(this).data('operate');
                let selected = ds.getSelection();

                if (selected.length === 0 && operate !== 'refresh') {
                    return false;
                }

                switch (operate) {
                    case 'preview':
                        $(selected[0]).find('.image-mask').trigger('click');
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
                            preConfirm: (value) => navigator.clipboard.writeText($(selected[0]).data('json').links[value])
                                .catch(() => { Swal.showValidationMessage('复制失败'); }),
                        }).then((result) => { if (result.isConfirmed) toastr.success('复制成功'); });
                        break;
                    }
                    case 'refresh': // 刷新
                        resetImages();
                        break;
                    case 'movements': // 移动到相册
                        methods.movements(this);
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
                        methods.detail(selected[0], this);
                        break;
                    case 'delete': // 删除
                        methods.delete();
                        break;
                }
            });
        </script>
    @endpush
</x-app-layout>

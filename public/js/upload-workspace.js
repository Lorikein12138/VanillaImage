/* global $, Alpine, ClipboardJS, loadImage, toastr, utils */
window.initUploadWorkspace = function (options) {
    const queue = new Map();
    const picker = $('#picker');
    const dropZone = $('#picker-dnd');
    const previews = $('#upload-preview');
    const links = $('#links');
    const linkTabs = $('#link-tabs [role=tab]');
    const rowTemplate = document.getElementById('image-preview-tpl');
    const previewable = (name) => !['psd', 'tif', 'tiff'].includes(extension(name));
    const extension = (name) => name.split('.').pop().toLowerCase();

    function updateQueue() {
        $('#upload-queue').prop('hidden', queue.size === 0);
        $('#queue-count').text(queue.size + ' 张');
        $('#upload-all').prop('disabled', !Array.from(queue.values()).some(isReady));
    }

    function isReady(item) {
        return item.status === 'waiting' || item.status === 'error';
    }

    function setStatus(item, status, text) {
        item.status = status;
        item.row.attr('data-state', status).find('.upload-info').text(text);
        item.row.find('[data-operate=upload]').prop('hidden', !isReady(item));
        item.row.find('progress').prop('hidden', status !== 'uploading');
        updateQueue();
    }

    function submit(item) {
        if (!isReady(item)) return;
        $(item.row).find('progress').val(0);
        setStatus(item, 'uploading', '准备上传');
        item.data.submit();
    }

    function remove(item) {
        queue.delete(item.data.guid);
        if (item.status === 'uploading') item.data.abort();
        item.row.remove();
        updateQueue();
    }

    function appendResults(result) {
        Object.entries(result).forEach(([key, value]) => {
            const panel = document.getElementById('link-panel-' + key);
            if (!panel) return;
            const row = $('<div>', { class: 'upload-result-row' });
            $('<p>', { class: 'upload-link-text', text: String(value), tabindex: 0 }).appendTo(row);
            $('<button>', { type: 'button', class: 'icon-button copy-link', title: '复制链接', 'aria-label': '复制链接' })
                .append($('<i>', { class: 'fas fa-copy', 'aria-hidden': 'true' }))
                .appendTo(row);
            row.appendTo(panel);
        });
        $('#links-container').prop('hidden', false);
    }

    picker.fileupload({
        url: options.url,
        paramName: 'file',
        autoUpload: false,
        dataType: 'json',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        limitMultiFileUploads: 1,
        limitConcurrentUploads: options.concurrency,
        pasteZone: $(document),
        dropZone: dropZone,
        formData: () => [{ name: 'strategy_id', value: $('#strategy-selected').data('id') }],
        paste: (_event, data) => {
            data.files = data.files.map((file) => new File([file], Date.now() + '.' + extension(file.name), {
                type: file.type,
                lastModified: file.lastModified,
            }));
            data.fromPaste = true;
        },
        add: (_event, data) => {
            const file = data.files[0];
            if (!options.allowedSuffixes.includes(extension(file.name))) {
                toastr.warning('不支持的图片格式 ' + file.name);
                return;
            }
            if (file.size > options.maxSize) {
                toastr.warning('图片 ' + file.name + ' 超出大小限制');
                return;
            }
            const id = utils.guid();
            const row = $(rowTemplate.content.firstElementChild.cloneNode(true)).attr('data-id', id);
            const item = { data, row, file, status: 'waiting' };
            data.guid = id;
            row.find('.upload-filename').text(file.name);
            row.find('.upload-size').text(utils.formatSize(file.size));
            previews.append(row);
            queue.set(id, item);
            updateQueue();

            if (previewable(file.name)) {
                loadImage(file, (image) => {
                    if (image.type === 'error') {
                        row.find('[data-operate=preview]').prop('disabled', true);
                        return;
                    }
                    row.find('img').attr('src', image.toDataURL()).prop('hidden', false);
                }, { maxWidth: 200, maxHeight: 200, meta: true, orientation: true, canvas: true });
            } else {
                row.find('[data-operate=preview]').prop('disabled', true);
            }
            if (data.fromPaste && options.uploadOnPaste) submit(item);
        },
        progress: (_event, data) => {
            const item = queue.get(data.guid);
            if (!item) return;
            const progress = Math.floor(data.loaded / data.total * 100);
            item.row.find('progress').val(progress);
            item.row.find('.upload-info').text('上传中 ' + progress + '%');
        },
        done: (_event, data) => {
            const item = queue.get(data.guid);
            if (!item) return;
            if (!data.result.status) {
                setStatus(item, 'error', '上传失败，' + data.result.message);
                return;
            }
            setStatus(item, 'success', '上传成功');
            if (options.clearUploaded) remove(item);
            appendResults(data.result.data.links);
            utils.setCapacityProgress(data.result.data.size);
        },
        fail: (_event, data) => {
            const item = queue.get(data.guid);
            if (!item || data.errorThrown === 'abort') return;
            const message = data.jqXHR?.status === 419 ? '令牌错误，请刷新网页重试' : '服务端异常，请稍后重试';
            setStatus(item, 'error', message);
        },
    });

    $(document).on('drop dragover', (event) => event.preventDefault());
    dropZone.on('dragover', (event) => {
        if (event.originalEvent.dataTransfer?.types.includes('Files')) dropZone.addClass('is-dragging');
    });
    dropZone.on('dragleave drop', () => dropZone.removeClass('is-dragging'));

    $('#choose-images').on('click', () => document.getElementById('picker').click());
    $('#upload-all').on('click', () => queue.forEach(submit));
    $('#clear').on('click', () => {
        queue.forEach(remove);
        $('#choose-images').trigger('focus');
    });
    previews.on('click', '[data-operate]', function () {
        const item = queue.get($(this).closest('[data-id]').data('id'));
        if (!item) return;
        if (this.dataset.operate === 'upload') submit(item);
        if (this.dataset.operate === 'remove') {
            const next = item.row.next().find('[data-operate=remove]').get(0)
                || item.row.prev().find('[data-operate=remove]').get(0)
                || document.getElementById('choose-images');
            remove(item);
            next.focus();
        }
        if (this.dataset.operate === 'preview') {
            const reader = new FileReader();
            reader.addEventListener('load', () => {
                $('#preview-modal img').attr('src', reader.result);
                Alpine.store('modal').open('preview-modal');
            });
            reader.readAsDataURL(item.file);
        }
    });

    linkTabs.on('click', function () {
        linkTabs.attr({ 'aria-selected': 'false', tabindex: '-1' });
        $(this).attr({ 'aria-selected': 'true', tabindex: '0' });
        links.children('[role=tabpanel]').prop('hidden', true);
        document.getElementById(this.getAttribute('aria-controls')).hidden = false;
    }).on('keydown', function (event) {
        const increment = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
        let index = linkTabs.index(this);
        if (increment) index = (index + increment + linkTabs.length) % linkTabs.length;
        else if (event.key === 'Home') index = 0;
        else if (event.key === 'End') index = linkTabs.length - 1;
        else return;
        event.preventDefault();
        linkTabs.eq(index).trigger('click').trigger('focus');
    });

    $('#clear-all').on('click', () => {
        links.children().empty();
        $('#links-container').prop('hidden', true);
        $('#choose-images').trigger('focus');
    });

    new ClipboardJS('#copy-all, .copy-link', {
        text: (trigger) => {
            if (trigger.id !== 'copy-all') return $(trigger).siblings('.upload-link-text').text();
            return links.children(':not([hidden])').find('.upload-link-text')
                .map((_index, element) => element.textContent).get().join('\r\n');
        },
    }).on('success', () => toastr.success('复制成功'))
        .on('error', () => toastr.warning('复制失败'));
};

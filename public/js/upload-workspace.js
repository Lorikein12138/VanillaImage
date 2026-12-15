/* global $, ClipboardJS, loadImage, utils */
window.initUploadWorkspace = function (root, options) {
    const workspace = $(root);
    const embedded = root.dataset.uploadWorkspace === 'embedded';
    const queue = new Map();
    const inputBatches = new WeakMap();
    const picker = workspace.find('[data-upload-picker]');
    const dropZone = workspace.find('[data-upload-drop]');
    const choose = workspace.find('[data-upload-choose]');
    const previews = workspace.find('[data-upload-rows]');
    const feedback = workspace.find('[data-upload-feedback]');
    const copyFeedback = workspace.find('[data-upload-copy-feedback]');
    const links = workspace.find('[data-upload-links]');
    const results = workspace.find('[data-upload-results]');
    const linkTabs = workspace.find('[role=tab]');
    const rowTemplate = workspace.find('[data-upload-row-template]').get(0);
    const previewDialog = workspace.find('[data-upload-preview-dialog]').get(0);
    const heading = document.getElementById(root.getAttribute('aria-labelledby'));
    const uploadAll = workspace.find('[data-upload-all]');
    const formatCopy = workspace.find('[data-upload-copy=format]');
    const total = workspace.find('[data-upload-total]');
    const extension = (name) => name.split('.').pop().toLowerCase();
    const isReady = (item) => item.status === 'waiting' || item.status === 'error';
    const isBusy = () => Array.from(queue.values()).some((item) => item.status === 'uploading');
    let batch = null;
    let opener = null;

    function updateIntake() {
        if (embedded) return;
        const compact = queue.size > 0 || !results.prop('hidden');
        workspace.toggleClass('has-uploads', compact);
        choose.find('[data-upload-choose-label]').text(compact ? '继续添加' : '选择图片');
    }

    function updateQueue() {
        const counts = { waiting: 0, uploading: 0, error: 0, success: 0 };
        queue.forEach((item) => counts[item.status]++);
        workspace.find('[data-upload-queue]').prop('hidden', queue.size === 0);
        workspace.find('[data-upload-count]').text([
            counts.waiting && `等待 ${counts.waiting} 张`,
            counts.uploading && `上传中 ${counts.uploading} 张`,
            counts.error && `失败 ${counts.error} 张`,
            counts.success && `成功 ${counts.success} 张`,
        ].filter(Boolean).join(' · '));
        const ready = counts.waiting + counts.error;
        workspace.find('[data-upload-clear], [data-upload-close]').prop('disabled', counts.uploading > 0);
        if (!embedded) {
            updateIntake();
            if (!ready && uploadAll.is(':focus')) choose.trigger('focus');
            const action = counts.waiting ? '上传' : '重试';
            uploadAll.prop('hidden', !ready).text(`${action} ${ready} 张`);
        }
        uploadAll.prop('disabled', !ready);
    }

    function setStatus(item, status, message) {
        const hadActionFocus = item.row.find('[data-operate=upload], [data-operate=retry]').is(':focus');
        item.status = status;
        item.row.attr('data-state', status).find('.upload-info').text(message);
        item.row.find('[data-operate=upload]').prop('hidden', status !== 'waiting');
        item.row.find('[data-operate=retry]').prop('hidden', status !== 'error');
        item.row.find('[data-upload-copy=item]').prop('hidden', status !== 'success');
        item.row.find('[data-operate=remove]').prop('disabled', embedded && status === 'uploading');
        if (!embedded) {
            const action = status === 'uploading' ? '取消上传' : '移出队列';
            item.row.find('[data-operate=remove]').attr({ title: action, 'aria-label': action });
        }
        item.row.find('progress').prop('hidden', status !== 'uploading');
        updateQueue();
        if (hadActionFocus && status === 'uploading') choose.trigger('focus');
    }

    function submit(item) {
        if (!isReady(item)) return;
        item.row.find('progress').val(0);
        const strategyId = Number($('#strategy-selected').data('id'));
        item.data.formData = [];
        if (strategyId > 0) item.data.formData.push({ name: 'strategy_id', value: strategyId });
        if (item.albumId != null) item.data.formData.push({ name: 'album_id', value: item.albumId });
        setStatus(item, 'uploading', '准备上传');
        item.data.submit();
    }

    function remove(item) {
        if (embedded && item.status === 'uploading') return;
        queue.delete(item.data.guid);
        if (item.status === 'uploading') item.data.abort();
        item.row.remove();
        updateQueue();
    }

    function activateTab(tab) {
        linkTabs.attr({ 'aria-selected': 'false', tabindex: '-1' });
        $(tab).attr({ 'aria-selected': 'true', tabindex: '0' });
        links.children('[role=tabpanel]').prop('hidden', true);
        document.getElementById(tab.getAttribute('aria-controls')).hidden = false;
        if (embedded) {
            formatCopy.prop('hidden', tab.dataset.tabName === 'url');
        } else {
            formatCopy.text('复制全部' + tab.textContent);
            copyFeedback.empty();
        }
    }

    function clearResults() {
        links.children().empty();
        results.prop('hidden', true);
        copyFeedback.empty();
        activateTab(linkTabs.get(0));
        updateIntake();
    }

    function appendResults(formats, filename) {
        Object.entries(formats).forEach(([key, value]) => {
            const panel = document.getElementById(root.id + '-link-' + key);
            if (!panel) return;
            const row = $('<div>', { class: 'upload-result-row' });
            const label = key === 'url' ? '复制直链' : '复制链接';
            if (!embedded) $('<p>', { class: 'upload-result-name', text: filename }).appendTo(row);
            $('<p>', { class: 'upload-link-text', text: String(value), tabindex: 0 }).appendTo(row);
            const copyLabel = embedded ? label : `${label} · ${filename}`;
            $('<button>', { type: 'button', class: 'icon-button', title: label, 'aria-label': copyLabel, 'data-upload-copy': 'result' })
                .append($('<i>', { class: 'fas fa-copy', 'aria-hidden': 'true' }))
                .appendTo(row);
            row.appendTo(panel);
        });
        results.prop('hidden', false);
        if (!embedded) copyFeedback.empty();
        updateIntake();
    }

    function captureInputBatch(event) {
        if (root.open) inputBatches.set(event, batch);
    }

    function intakeBelongsToBatch(event) {
        if (!embedded) feedback.empty();
        return !embedded || (root.open && inputBatches.get(event.delegatedEvent?.originalEvent) === batch);
    }

    picker.fileupload({
        url: options.url,
        paramName: 'file',
        autoUpload: false,
        dataType: 'json',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        limitMultiFileUploads: 1,
        limitConcurrentUploads: options.concurrency,
        pasteZone: false,
        dropZone,
        change: intakeBelongsToBatch,
        drop: intakeBelongsToBatch,
        paste: (event, data) => {
            const originalEvent = event.delegatedEvent?.originalEvent;
            const target = originalEvent?.target;
            if (!data.files.length || target?.closest?.('input, textarea, [contenteditable]:not([contenteditable=false])')) return false;
            if (embedded && (!root.open || previewDialog.open)) return false;
            if (!embedded && $('dialog[open], [aria-modal=true]:visible').length) return false;
            data.files = data.files.filter((file) => file.type.startsWith('image/'));
            if (!data.files.length) return false;
            if (!embedded) feedback.empty();
            data.files = data.files.map((file) => new File([file], utils.guid() + '.' + extension(file.name), {
                type: file.type,
                lastModified: file.lastModified,
            }));
            originalEvent?.preventDefault();
            data.fromPaste = true;
        },
        add: (_event, data) => {
            if (embedded && !root.open) return;
            const file = data.files[0];
            if (!options.allowedSuffixes.includes(extension(file.name))) {
                feedback.text('不支持的图片格式 ' + file.name);
                return;
            }
            if (file.size > options.maxSize) {
                feedback.text('图片 ' + file.name + ' 超出大小限制');
                return;
            }
            const id = utils.guid();
            const row = $(rowTemplate.content.firstElementChild.cloneNode(true)).attr('data-id', id);
            const albumId = batch?.albumId;
            const item = { data, row, file, albumId, status: 'waiting' };
            data.guid = id;
            row.find('.upload-filename').text(file.name);
            if (!embedded) row.find('[data-upload-copy=item]').attr('aria-label', `复制直链 · ${file.name}`);
            row.find('.upload-size').text(utils.formatSize(file.size));
            previews.append(row);
            queue.set(id, item);
            updateQueue();

            if (['psd', 'tif', 'tiff'].includes(extension(file.name))) {
                row.find('[data-operate=preview]').prop('disabled', true);
            } else {
                loadImage(file, (image) => {
                    if (image.type === 'error') {
                        row.find('[data-operate=preview]').prop('disabled', true);
                        return;
                    }
                    row.find('img').attr('src', image.toDataURL()).prop('hidden', false);
                }, { maxWidth: 200, maxHeight: 200, meta: true, orientation: true, canvas: true });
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
            const image = data.result?.data;
            if (!data.result?.status || !image?.links) {
                setStatus(item, 'error', '上传失败，' + (data.result?.message || '服务端异常，请稍后重试'));
                return;
            }
            item.directLink = image.links.url;
            setStatus(item, 'success', '上传成功');
            appendResults(image.links, item.file.name);
            if (options.clearUploaded) {
                const hadFocus = item.row.get(0).contains(document.activeElement);
                remove(item);
                if (hadFocus && !embedded) formatCopy.trigger('focus');
            }
            if (!embedded) total.text(Number(total.text()) + 1);
            utils.setCapacityProgress(image.size);
            root.dispatchEvent(new CustomEvent('vanillaimage:upload-success', {
                bubbles: true,
                detail: { albumId: item.albumId, image, links: image.links },
            }));
        },
        fail: (_event, data) => {
            const item = queue.get(data.guid);
            if (!item || data.errorThrown === 'abort') return;
            const message = data.jqXHR?.status === 419 ? '令牌错误，请刷新网页重试'
                : data.jqXHR?.responseJSON?.message || '服务端异常，请稍后重试';
            setStatus(item, 'error', '上传失败，' + message);
        },
    });

    // Blueimp replaces the file input after selection. Locate the current input when needed.
    choose.on('click', () => {
        feedback.empty();
        root.querySelector('[data-upload-picker]').click();
    });
    uploadAll.on('click', () => queue.forEach(submit));
    workspace.find('[data-upload-clear]').on('click', () => {
        queue.forEach(remove);
        feedback.empty();
        choose.trigger('focus');
    });
    dropZone.on('dragover', (event) => {
        if (event.originalEvent.dataTransfer?.types.includes('Files')) dropZone.addClass('is-dragging');
    });
    dropZone.on('dragleave drop', () => dropZone.removeClass('is-dragging'));
    $(document).on('drop dragover', (event) => {
        if ((!embedded || root.open) && event.originalEvent?.dataTransfer?.types.includes('Files')) event.preventDefault();
    });

    function itemFor(element) {
        return queue.get(element.closest('[data-id]')?.dataset.id);
    }

    previews.on('click', '[data-operate]', function () {
        const item = itemFor(this);
        if (!item) return;
        switch (this.dataset.operate) {
            case 'upload':
            case 'retry':
                submit(item);
                break;
            case 'remove': {
                const next = item.row.next().find('[data-operate=remove]:enabled').get(0)
                    || item.row.prev().find('[data-operate=remove]:enabled').get(0) || choose.get(0);
                remove(item);
                next.focus();
                break;
            }
            case 'preview': {
                const imageUrl = URL.createObjectURL(item.file);
                const image = previewDialog.querySelector('img');
                image.src = imageUrl;
                image.alt = item.file.name;
                previewDialog.addEventListener('close', () => {
                    image.removeAttribute('src');
                    URL.revokeObjectURL(imageUrl);
                    if (!embedded && !this.isConnected) choose.trigger('focus');
                }, { once: true });
                previewDialog.showModal();
                break;
            }
        }
    });

    linkTabs.on('click', function () {
        activateTab(this);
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

    workspace.find('[data-upload-clear-results]').on('click', () => {
        clearResults();
        feedback.empty();
        choose.trigger('focus');
    });

    function showCopyFeedback(trigger, message, failed = false) {
        const item = itemFor(trigger);
        if (item) item.row.find('.upload-info').text('上传成功 · ' + message);
        else {
            copyFeedback.get(0).toggleAttribute('data-error', failed);
            copyFeedback.text(message);
        }
    }

    new ClipboardJS('#' + root.id + ' [data-upload-copy]', {
        container: root,
        text: (trigger) => {
            const format = trigger.dataset.uploadCopy;
            if (format === 'item') return itemFor(trigger)?.directLink;
            if (format === 'result') return $(trigger).siblings('.upload-link-text').text();
            const panel = format === 'url' ? links.children('[data-tab=url]') : links.children(':not([hidden])');
            return panel.find('.upload-link-text').map((_index, element) => element.textContent).get().join('\r\n');
        },
    }).on('success', (event) => {
        showCopyFeedback(event.trigger, '复制成功');
        event.clearSelection();
    }).on('error', (event) => showCopyFeedback(event.trigger, '复制失败，请选择链接后手动复制', true));

    const hasPointer = window.matchMedia('(any-pointer: fine)').matches;
    workspace.find('[data-upload-drop-hint]').prop('hidden', !hasPointer || !$.support.xhrFormDataFileUpload);
    workspace.find('[data-upload-paste-hint]').prop('hidden', !('ClipboardEvent' in window) || !hasPointer);

    if (!embedded) {
        if (/Mac|iPhone|iPad/.test(navigator.platform)) workspace.find('[data-upload-modifier]').text('⌘');
        picker.fileupload('option', 'pasteZone', $(document));
        return;
    }

    const panelAnchor = root.parentElement.querySelector('.image-toolbar');

    function positionPanel() {
        if (!panelAnchor) return;
        const bounds = panelAnchor.getBoundingClientRect();
        root.style.setProperty('--upload-panel-top', `${bounds.bottom}px`);
        root.style.setProperty('--upload-panel-right', `${Math.max(window.innerWidth - bounds.right, 0)}px`);
    }

    const panelObserver = new ResizeObserver(positionPanel);

    function pausePaste() {
        workspace.find('[data-upload-picker]').fileupload('option', 'pasteZone', false);
    }

    function close() {
        if (!root.open) return true;
        if (isBusy()) return false;
        pausePaste();
        root.close();
        return true;
    }

    root.uploadWorkspace = {
        open({ albumId, albumName, trigger }) {
            if (!Number.isSafeInteger(albumId) || albumId < 0) return false;
            const previousBatchHasFiles = batch && batch.albumId !== albumId && Array.from(queue.values()).some(isReady);
            if (previousBatchHasFiles) {
                feedback.text('还有等待上传或失败的图片。处理或清空队列后可切换目标相册。');
            } else if (!batch || batch.albumId !== albumId) {
                if (isBusy()) return false;
                queue.forEach(remove);
                clearResults();
                feedback.empty();
                batch = { albumId, albumName: albumId === 0 ? '未分类' : albumName };
            }
            heading.textContent = '上传到' + batch.albumName;
            if (!root.open) {
                opener = trigger || document.activeElement;
                positionPanel();
                root.showModal();
                heading.focus({ preventScroll: true });
                workspace.find('[data-upload-picker]').fileupload('option', 'pasteZone', $(document));
                if (panelAnchor) panelObserver.observe(panelAnchor);
                window.addEventListener('resize', positionPanel);
            }
            return !previousBatchHasFiles;
        },
        close,
    };

    root.addEventListener('change', captureInputBatch, true);
    root.addEventListener('drop', captureInputBatch, true);
    root.addEventListener('cancel', (event) => {
        if (event.target !== root) return;
        event.preventDefault();
        close();
    });
    root.addEventListener('close', () => {
        if (root.open) return;
        pausePaste();
        panelObserver.disconnect();
        window.removeEventListener('resize', positionPanel);
        opener?.focus({ preventScroll: true });
        opener = null;
    });
    workspace.find('[data-upload-close]').on('click', close);
};

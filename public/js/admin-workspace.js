(() => {
    'use strict';

    const workspace = document.querySelector('.admin-workspace');
    if (!workspace) return;

    const dateFormat = new Intl.DateTimeFormat('zh-CN', {
        dateStyle: 'medium',
        timeStyle: 'medium',
        hour12: false,
    });
    window.viAdminDate = value => {
        if (!value) return '—';
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? window.viEscapeHtml(value) : dateFormat.format(date);
    };

    const sections = Array.from(workspace.querySelectorAll('.admin-sections a'));
    if (sections.length) {
        const menu = workspace.querySelector('.admin-sections');
        function markSection() {
            const boundary = menu.getBoundingClientRect().bottom + 40;
            const atEnd = window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2;
            const current = sections.find(link => link.hash === location.hash);
            let active = sections.filter(link => document.querySelector(link.hash).getBoundingClientRect().top <= boundary).at(-1) || sections[0];
            if (atEnd) active = current && document.querySelector(current.hash).getBoundingClientRect().top > 0 ? current : sections.at(-1);
            if (active.hasAttribute('aria-current')) return;
            sections.forEach(link => link.removeAttribute('aria-current'));
            active.setAttribute('aria-current', 'location');
            menu.scrollLeft = active.offsetLeft - (menu.clientWidth - active.offsetWidth) / 2;
        }
        document.addEventListener('scroll', markSection, { passive: true });
        window.addEventListener('resize', markSection);
        window.addEventListener('hashchange', markSection);
        markSection();
    }

    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-delete-url]');
        if (!button) return;
        const result = await Swal.fire({
            titleText: button.dataset.deleteTitle || '确认删除该图片吗？',
            text: button.dataset.deleteMessage || '记录与原始文件将一起删除。',
            icon: 'warning',
            showCancelButton: true,
            focusCancel: true,
            cancelButtonText: '取消',
            confirmButtonText: '确认删除',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            allowEscapeKey: () => !Swal.isLoading(),
            preConfirm: async () => {
                try {
                    const { data } = await axios.delete(button.dataset.deleteUrl);
                    if (data.status) return true;
                    Swal.showValidationMessage(window.viEscapeHtml(data.message || '删除失败。'));
                } catch {
                    Swal.showValidationMessage('删除请求失败，请刷新后检查记录。');
                }
                return false;
            },
        });
        if (result.isConfirmed) window.location.reload();
    });

    workspace.querySelectorAll('form[data-reset-brand]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const result = await Swal.fire({
                titleText: '恢复默认' + form.dataset.resetBrand + '？',
                text: '当前自定义图片将被移除。',
                showCancelButton: true,
                focusCancel: true,
                cancelButtonText: '取消',
                confirmButtonText: '恢复默认',
            });
            if (result.isConfirmed) form.submit();
        });
    });

    const tabs = Array.from(workspace.querySelectorAll('[role="tab"]'));
    function activateTab(current) {
        tabs.forEach(tab => {
            const selected = tab === current;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            document.getElementById(tab.getAttribute('aria-controls')).hidden = !selected;
        });
    }
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activateTab(tab));
        tab.addEventListener('keydown', event => {
            const targets = {
                Home: 0,
                End: tabs.length - 1,
                ArrowLeft: (index + tabs.length - 1) % tabs.length,
                ArrowRight: (index + 1) % tabs.length,
            };
            const next = tabs[targets[event.key]];
            if (!next) return;
            event.preventDefault();
            activateTab(next);
            next.focus();
        });
    });

    // Reveal an invalid control before the browser attempts to focus it.
    workspace.addEventListener('invalid', event => {
        const panel = event.target.closest('[role="tabpanel"]');
        if (panel?.hidden) activateTab(document.getElementById(panel.getAttribute('aria-labelledby')));
    }, true);

    const storage = workspace.querySelector('select[name="key"]');
    if (storage) {
        const drivers = workspace.querySelectorAll('[data-driver]');
        function selectDriver() {
            drivers.forEach(panel => {
                const active = panel.dataset.driver === storage.value;
                panel.hidden = !active;
                panel.querySelectorAll('input, select, textarea').forEach(input => {
                    input.disabled = !active;
                });
            });
        }
        storage.addEventListener('change', selectDriver);
        selectDriver();
    }

    workspace.querySelectorAll('[data-select]').forEach(radio => {
        function showOptions() {
            if (!radio.checked) return;
            const attr = 'data-' + radio.dataset.select + '-driver';
            workspace.querySelectorAll('[' + attr + ']').forEach(panel => {
                panel.hidden = panel.getAttribute(attr) !== radio.value;
                panel.classList.remove('hidden');
            });
        }
        radio.addEventListener('change', showOptions);
        showOptions();
    });

    workspace.querySelectorAll('form[data-admin-method]').forEach(form => {
        const submit = form.querySelector('[type="submit"]');
        const message = document.createElement('span');
        message.className = 'admin-feedback';
        message.setAttribute('role', 'status');
        submit.parentElement.prepend(message);
        form.addEventListener('input', () => { message.textContent = ''; });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (submit.disabled) return;
            submit.disabled = true;
            message.textContent = '正在保存…';
            message.classList.remove('is-error');
            let redirecting = false;
            try {
                const { data } = await axios({
                    url: form.action,
                    method: form.dataset.adminMethod,
                    data: $(form).serialize(),
                });
                message.classList.toggle('is-error', !data.status);
                message.textContent = data.message || (data.status ? '已保存' : '保存失败，请检查填写内容。');
                if (data.status && form.dataset.return) {
                    redirecting = true;
                    window.location.assign(form.dataset.return);
                }
            } catch (error) {
                message.classList.add('is-error');
                message.textContent = error.response?.data?.message || '保存失败，请检查网络后重试。';
            } finally {
                submit.disabled = redirecting;
            }
        });
    });

    workspace.querySelector('#clear-cache')?.addEventListener('click', async event => {
        const button = event.currentTarget;
        const result = await Swal.fire({
            title: '清除该角色组的图片缓存？',
            text: '再次访问图片时将重新生成缓存。',
            icon: 'warning',
            showCancelButton: true,
            focusCancel: true,
            cancelButtonText: '取消',
            confirmButtonText: '清除缓存',
        });
        if (!result.isConfirmed) return;
        button.disabled = true;
        button.textContent = '正在清除…';
        try {
            const { data } = await axios.delete(button.dataset.url);
            toastr[data.status ? 'success' : 'error'](data.message);
        } catch {
            toastr.error('缓存清除失败，请稍后重试。');
        } finally {
            button.disabled = false;
            button.textContent = '清除缓存';
        }
    });

    workspace.querySelectorAll('.vi-table').forEach(table => {
        const labels = Array.from(table.tHead.rows[0].cells, cell => cell.textContent.trim());
        for (const row of table.tBodies[0].rows) {
            Array.from(row.cells).forEach((cell, index) => { cell.dataset.label = labels[index]; });
        }
    });

    workspace.querySelectorAll('.admin-file input').forEach(input => {
        const preview = input.closest('section').querySelector('img');
        const current = preview.src;
        const status = input.closest('.admin-file').querySelector('[role="status"]');
        let pending;
        preview.hidden = !preview.naturalWidth;
        preview.onload = () => { preview.hidden = false; };
        preview.onerror = () => { preview.hidden = true; };
        input.addEventListener('change', () => {
            if (pending) URL.revokeObjectURL(pending);
            const file = input.files[0];
            const oversize = file && file.size > 512 * 1024;
            status.textContent = file?.name || '未选择文件';
            input.setCustomValidity(oversize ? '请选择不超过 512 KB 的文件。' : '');
            if (oversize) input.reportValidity();
            pending = file && !oversize ? URL.createObjectURL(file) : null;
            preview.src = pending || current;
        });
    });
})();

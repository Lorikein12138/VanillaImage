/* global axios, Swal */
(() => {
    const group = document.querySelector('.profile-avatar');
    const preview = group.querySelector('[data-avatar]');
    const picker = document.getElementById('avatar-file');
    const choose = document.getElementById('avatar-choose');
    const save = document.getElementById('avatar-save');
    const cancel = document.getElementById('avatar-cancel');
    const reset = document.getElementById('avatar-reset');
    const feedback = document.getElementById('avatar-feedback');
    let current = preview.src;
    let custom = !reset.hidden;
    let pending = null;
    let objectUrl = null;

    function message(text, error = false) {
        feedback.toggleAttribute('data-error', error);
        feedback.textContent = text;
    }

    function show(image, url) {
        image.src = url;
        image.hidden = false;
    }

    function clearPreview() {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = pending = null;
        show(preview, current);
        save.hidden = cancel.hidden = true;
        reset.hidden = !custom;
        choose.focus({ preventScroll: true });
    }

    choose.addEventListener('click', () => picker.click());
    cancel.addEventListener('click', () => {
        clearPreview();
        message('');
    });
    picker.addEventListener('change', async () => {
        const file = picker.files[0];
        if (!file) return;
        picker.value = '';
        clearPreview();
        if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
            return message('请选择 JPG、PNG 或 WebP 图片。', true);
        }
        if (file.size > 2 * 1024 * 1024) return message('头像大小不能超过 2 MB。', true);

        const image = new Image();
        image.src = objectUrl = URL.createObjectURL(file);
        message('正在读取图片…');
        reset.hidden = true;
        try {
            await image.decode();
        } catch {
            if (objectUrl !== image.src) return;
            clearPreview();
            return message('无法读取这张图片，请重新选择。', true);
        }
        if (objectUrl !== image.src) return;
        const { naturalWidth: width, naturalHeight: height } = image;
        if (Math.max(width, height) > 4096 || width * height > 12000000) {
            clearPreview();
            return message('图片宽高不能超过 4096 像素，总像素不能超过 1200 万。', true);
        }
        pending = file;
        show(preview, objectUrl);
        save.hidden = cancel.hidden = false;
        message('正在预览，保存头像后生效。');
        save.focus({ preventScroll: true });
    });

    async function update(remove) {
        group.querySelectorAll('button').forEach(button => { button.disabled = true; });
        message(remove ? '正在恢复默认头像…' : '正在保存头像…');
        try {
            const body = new FormData();
            if (!remove) body.append('avatar', pending);
            const { data } = await axios({
                url: group.dataset.endpoint,
                method: remove ? 'delete' : 'post',
                data: remove ? undefined : body,
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            });
            if (!data.status || !data.data?.avatar) {
                message(data.message || '保存失败，请重新登录后重试。', true);
                return;
            }
            current = data.data.avatar;
            custom = !remove;
            clearPreview();
            document.querySelectorAll('.workspace-header [data-avatar]').forEach(image => show(image, current));
            message(data.message);
        } catch (error) {
            const response = error.response?.data;
            message(response?.errors?.avatar?.[0] || response?.message || '头像更新失败，请重试。', true);
        } finally {
            group.querySelectorAll('button').forEach(button => { button.disabled = false; });
            (pending ? save : choose).focus({ preventScroll: true });
        }
    }

    save.addEventListener('click', () => update(false));
    reset.addEventListener('click', async () => {
        const result = await Swal.fire({
            title: '恢复默认头像？',
            text: '当前自定义头像将被移除。',
            showCancelButton: true,
            confirmButtonText: '恢复默认',
            cancelButtonText: '取消',
        });
        if (result.isConfirmed) update(true);
    });
})();

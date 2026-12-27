const assert = require('node:assert/strict');
const { test } = require('node:test');
const { readFileSync } = require('node:fs');
const vm = require('node:vm');

// Exercise the workspace against a controlled transport. No browser or npm install required.
function workspace(embedded = false, clearUploaded = false) {
    let id = 0;
    let upload;
    const clicks = {};
    const requests = [];
    const element = {
        content: { firstElementChild: { cloneNode() { return {}; } } },
        contains: () => false, focus() {}, getAttribute() {}, dataset: { tabName: 'url' },
    };
    const $ = selector => ({
        find: $, next: $, prev: $, children: $, get: () => element, data: () => 2, is: () => false,
        on(type, delegate, handler) {
            if (type === 'click') clicks[handler ? delegate : selector] = handler || delegate;
            return this;
        },
        fileupload(options) { if (typeof options === 'object') upload = options; },
        attr() { return this; }, prop() { return this; }, text() { return this; },
        toggleClass() {}, trigger() {}, append() { return this; }, appendTo() {}, empty() {}, val() {}, remove() {},
    });
    $.support = {};
    class ClipboardJS { on() { return this; } }
    const window = { matchMedia: () => ({ matches: false }) };
    const context = {
        window, $, ClipboardJS, loadImage() {}, navigator: {}, document: { getElementById: () => element },
        CustomEvent: class {}, utils: { guid: () => String(++id), formatSize() {}, setCapacityProgress() {} },
    };
    vm.runInNewContext(readFileSync(require.resolve('../public/js/upload-workspace.js'), 'utf8'), context);
    const root = {
        dataset: { uploadWorkspace: embedded ? 'embedded' : 'standalone' },
        getAttribute() {}, addEventListener() {}, dispatchEvent() {},
        showModal() { this.open = true; }, close() { this.open = false; },
    };
    window.initUploadWorkspace(root, {
        allowedSuffixes: ['png'], maxSize: 100, uploadOnPaste: true, clearUploaded,
    });
    return {
        requests, dialog: root.uploadWorkspace, heading: element,
        clear: () => clicks['[data-upload-clear]'](),
        add(name, fromPaste = false) {
            const data = {
                files: [{ name, size: 5 }], fromPaste,
                abort() { data.complete(); },
                submit() {
                    requests.push(name);
                    return new Promise(resolve => { data.complete = resolve; });
                },
            };
            upload.add(null, data);
            return data;
        },
        start: () => clicks['[data-upload-all]'](),
        operate(data, operate) {
            clicks['[data-operate]'].call({ dataset: { operate }, closest: () => ({ dataset: { id: data.guid } }) });
        },
        async succeed(data) {
            data.result = { status: true, data: { links: { url: '/file.png' }, size: 5 } };
            upload.done(null, data);
            data.complete();
            await new Promise(resolve => setImmediate(resolve));
        },
        async fail(data) {
            upload.fail(null, data);
            data.complete();
            await new Promise(resolve => setImmediate(resolve));
        },
    };
}

test('upload all waits for each response and keeps retry and paste behind the batch', async () => {
    const queue = workspace();
    const first = queue.add('z.png');
    const second = queue.add('a.png');
    const third = queue.add('b.png');
    queue.start();
    queue.start();
    queue.operate(third, 'upload');
    const pasted = queue.add('paste.png', true);
    assert.deepEqual(queue.requests, ['z.png']);
    await queue.fail(first);
    assert.deepEqual(queue.requests, ['z.png', 'a.png']);
    await queue.fail(second);
    assert.deepEqual(queue.requests, ['z.png', 'a.png', 'b.png']);
    await queue.fail(third);
    assert.deepEqual(queue.requests, ['z.png', 'a.png', 'b.png', 'paste.png']);
    await queue.fail(pasted);
    queue.operate(first, 'retry');
    assert.deepEqual(queue.requests, ['z.png', 'a.png', 'b.png', 'paste.png', 'z.png']);
});

test('removing a scheduled file and aborting the current upload skip directly to the next file', async () => {
    const queue = workspace();
    const first = queue.add('z.png');
    const second = queue.add('a.png');
    queue.add('b.png');
    queue.start();
    queue.operate(second, 'remove');
    queue.operate(first, 'remove');
    await new Promise(resolve => setImmediate(resolve));
    assert.deepEqual(queue.requests, ['z.png', 'b.png']);
});

test('clearing a previous album queue switches new requests to the requested destination', async () => {
    const queue = workspace(true);
    queue.dialog.open({ albumId: 11, albumName: 'A' });
    const old = queue.add('old.png');
    queue.start();
    assert.equal(queue.dialog.close(), false);
    await queue.fail(old);
    queue.dialog.close();
    assert.equal(queue.dialog.open({ albumId: 22, albumName: 'B' }), false);
    assert.match(queue.heading.textContent, /A/);
    queue.clear();
    const next = queue.add('new.png');
    queue.start();
    assert.equal(next.formData.find(field => field.name === 'album_id').value, 22);
    assert.match(queue.heading.textContent, /B/);
});

test('paste targets the newly requested album after retry and automatic preview removal', async () => {
    const queue = workspace(true, true);
    queue.dialog.open({ albumId: 11, albumName: 'A' });
    const old = queue.add('old.png');
    queue.start();
    await queue.fail(old);
    queue.dialog.close();
    queue.dialog.open({ albumId: 0, albumName: '' });
    queue.operate(old, 'retry');
    assert.equal(old.formData.find(field => field.name === 'album_id').value, 11);
    await queue.succeed(old);
    const pasted = queue.add('paste.png', true);
    assert.equal(pasted.formData.find(field => field.name === 'album_id').value, 0);
    assert.deepEqual(queue.requests, ['old.png', 'old.png', 'paste.png']);
});

@if($_is_notice)

    <x-modal id="notice-modal" title="站点公告">
        <div class="markdown-body break-words overflow-x-auto">
            {!! \Illuminate\Support\Str::markdown(\App\Utils::config(\App\Enums\ConfigKey::SiteNotice), ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
        </div>
        <div class="mt-4 w-full text-right">
            <x-button type="button" @click="$store.modal.close('notice-modal');">知道了</x-button>
        </div>
    </x-modal>

    @push('scripts')
        <script>
            (() => {
                const hash = "{{ md5(\App\Utils::config(\App\Enums\ConfigKey::SiteNotice)) }}";
                function showNotice() {
                    Alpine.store('modal').open('notice-modal');
                    try {
                        localStorage.setItem('notice-hash', hash);
                    } catch {
                        // Private browsing may disable persistent storage.
                    }
                }
                document.getElementById('open-notice')?.addEventListener('click', showNotice);
                setTimeout(() => {
                    try {
                        if (localStorage.getItem('notice-hash') === hash) return;
                    } catch {
                        // Keep the manual entry available without interrupting each visit.
                        return;
                    }
                    if (document.querySelector('dialog[open], .image-drawer.is-open, .viewer-in, .swal2-show, .vi-dropdown [aria-expanded=true]')) return;
                    if ([...document.querySelectorAll('.vi-dialog')].some(dialog => dialog.getClientRects().length)) return;
                    if (document.activeElement.matches('input, textarea, select, [contenteditable=true]')) return;
                    showNotice();
                }, 1000);
            })();
        </script>
    @endpush
@endif

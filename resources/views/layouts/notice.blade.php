@if($_is_notice)
    <button type="button" class="header-button" id="open-notice" aria-haspopup="dialog" aria-controls="notice-modal">
        <i class="fas fa-envelope" aria-hidden="true"></i>
        <span class="header-button-label">公告</span>
    </button>
    @push('scripts')
        <script>
            $('#open-notice').click(function () {
                openNotice();
            });
        </script>
    @endpush
@endif

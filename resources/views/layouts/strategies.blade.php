<!-- Strategies dropdown -->
<x-dropdown>
    <x-slot name="trigger">
        <button type="button" class="header-button" aria-labelledby="strategy-label strategy-selected">
            <i class="fas fa-hdd" aria-hidden="true"></i><span id="strategy-label" class="sr-only">储存策略</span>
            <span class="header-button-label" id="strategy-selected" data-id="0">获取中...</span>
        </button>
    </x-slot>

    <x-slot name="content">
        <p class="vi-dropdown-caption">储存策略</p>
        <div id="strategies">
            @foreach($_group->strategies as $strategy)
                <button type="button" class="vi-dropdown-link" data-id="{{ $strategy->id }}">{{ $strategy->name }}</button>
            @endforeach
        </div>
    </x-slot>
</x-dropdown>

@push('scripts')
    <script>
        (() => {
            const strategies = $('#strategies button');
            const preferred = @json(Auth::check() ? Auth::user()->configs->get('default_strategy') : 0);
            let saved;
            try {
                saved = localStorage.getItem('strategy');
            } catch {
                // Storage can be unavailable in the current browser context.
            }
            const initial = Number(preferred) || Number(saved);
            const selected = strategies.filter((_, button) => Number(button.dataset.id) === initial);
            const show = button => {
                const id = button.data('id');
                $('#strategy-selected').text(button.text()).data('id', id);
                strategies.attr('aria-pressed', 'false');
                button.attr('aria-pressed', 'true');
                try {
                    localStorage.setItem('strategy', id);
                } catch {
                    // Keep the strategy usable for the current page.
                }
            };
            show(selected.length ? selected : strategies.first());
            strategies.on('click', async function () {
                const button = $(this);
                if (button.attr('aria-pressed') === 'true') return;
                @auth
                    strategies.prop('disabled', true);
                    try {
                        const { data } = await axios.put('{{ route('settings.strategy.set') }}', { id: button.data('id') });
                        if (!data.status) return toastr.error(data.message);
                        $('#default_strategy').val(button.data('id'));
                    } catch {
                        return toastr.error('切换储存策略失败，请重试。');
                    } finally {
                        strategies.prop('disabled', false);
                    }
                @endauth
                show(button);
            });
            document.addEventListener('profile-saved', () => {
                const strategy = strategies.filter((_, button) => button.dataset.id === $('#default_strategy').val());
                show(strategy.length ? strategy : strategies.first());
            });
        })();
    </script>
@endpush

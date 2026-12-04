@props(['id' => 'modal', 'title' => '详细信息'])

<div {{ $attributes->merge(['id' => $id, 'class' => 'vi-dialog']) }} role="dialog" aria-modal="true"
     aria-labelledby="{{ $id }}-title" x-data="viDialog(@js($id))" x-cloak
     x-show="$store.modal.isOpen(@js($id))"
     x-effect="track($store.modal.isOpen(@js($id)))"
     @keydown="handleKey($event)" @click.self="close()">
    <div class="vi-dialog-panel">
        <header class="vi-dialog-heading">
            <h2 id="{{ $id }}-title" x-ref="heading" tabindex="-1">{{ $title }}</h2>
            <button type="button" class="icon-button" aria-label="关闭" @click="close()"><i class="fas fa-times" aria-hidden="true"></i></button>
        </header>
        <div class="vi-dialog-content" :aria-busy="$store.modal.isLoading(@js($id)).toString()">
            <div class="flex items-center justify-center h-24" role="status" aria-label="加载中" x-show="$store.modal.isLoading(@js($id))">
                <x-loading-spin />
            </div>
            <div x-show="!$store.modal.isLoading(@js($id))">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>

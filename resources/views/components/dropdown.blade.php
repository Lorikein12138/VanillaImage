@props(['direction' => 'left'])

<div class="vi-dropdown" x-data="viDropdown" @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) open = false" @click.outside="open = false" @close.stop="close()" x-cloak
     @keydown.escape="if (open) { $event.preventDefault(); $event.stopPropagation(); close(); }"
     @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)">
    <div x-ref="trigger" @click="open = !open">
        {{ $trigger }}
    </div>
    <div class="vi-dropdown-panel {{ $direction === 'right' ? 'vi-dropdown-start' : '' }}" x-ref="panel" x-show="open"
         x-transition.opacity.duration.120ms @click="if ($event.target.closest('a, button')) close()">
        {{ $content }}
    </div>
</div>

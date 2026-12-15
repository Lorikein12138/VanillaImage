<div id="tabs" class="admin-tabs" role="tablist" aria-label="角色组配置">
    @foreach(['basic' => '常规配置', 'review' => '图片审核', 'protection' => '原图保护', 'watermark' => '水印配置'] as $key => $label)
        <button type="button" role="tab" id="tab-{{ $key }}" data-target="{{ $key }}"
                aria-controls="panel-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                tabindex="{{ $loop->first ? 0 : -1 }}">{{ $label }}</button>
    @endforeach
</div>

@section('title', '储存策略管理')

@include('admin.workspace')

<x-app-layout>
    <div class="admin-workspace admin-list">
        <form id="search-form" role="search" class="admin-searchbar" action="{{ route('admin.strategies') }}" method="get">
            <input type="search" name="keywords" aria-label="搜索储存策略" placeholder="策略名称" value="{{ request('keywords') }}" />
            <button type="submit" class="vi-button vi-button-secondary"><i class="fas fa-search" aria-hidden="true"></i>搜索</button>
            @if(request()->filled('keywords'))
                <a class="header-button" href="{{ route('admin.strategies') }}">重置</a>
            @endif
            <a class="vi-button admin-create" href="{{ route('admin.strategy.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>创建储存策略</a>
        </form>
        <p class="admin-count">共 {{ $strategies->total() }} 个储存策略</p>

        <x-table label="储存策略列表" :columns="['ID', '名称', '驱动', '图片数量', '已使用储存', '操作']">
            @foreach($strategies as $strategy)
            <tr data-id="{{ $strategy->id }}">
                <td class="px-6 py-4 whitespace-nowrap">{{ $strategy->id }}</td>
                <td class="px-6 py-4 whitespace-nowrap name">{{ $strategy->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="vi-badge">
                        {{ \App\Models\Strategy::DRIVERS[$strategy->key] ?? '已停止支持' }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $strategy->images_count }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ \App\Utils::formatSize($strategy->images_sum_size * 1024) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                    @if(isset(\App\Models\Strategy::DRIVERS[$strategy->key]))
                        <a href="{{ route('admin.strategy.edit', ['id' => $strategy->id]) }}" class="text-indigo-600 hover:text-indigo-900">编辑</a>
                    @endif
                    <button type="button" data-operate="delete" data-delete-url="{{ route('admin.strategy.delete', ['id' => $strategy->id]) }}"
                                data-delete-title="删除储存策略「{{ $strategy->name }}」？" data-delete-message="仅关联此策略的角色组将无法上传，现有图片也将无法在系统内预览。"
                                class="text-red-600 hover:text-red-900">删除</button>
                </td>
            </tr>
            @endforeach
        </x-table>
        @if($strategies->isEmpty())
            <x-no-data message="没有找到任何储存策略"/>
        @else
            <div class="mt-4">
                {{ $strategies->links() }}
            </div>
        @endif
    </div>

</x-app-layout>

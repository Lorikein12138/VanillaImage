@section('title', '角色组管理')

@include('admin.workspace')

<x-app-layout>
    <div class="admin-workspace admin-list">
        <form id="search-form" role="search" class="admin-searchbar" action="{{ route('admin.groups') }}" method="get">
            <input type="search" name="keywords" aria-label="搜索角色组" placeholder="角色组名称" value="{{ request('keywords') }}" />
            <button type="submit" class="vi-button vi-button-secondary"><i class="fas fa-search" aria-hidden="true"></i>搜索</button>
            @if(request()->filled('keywords'))
                <a class="header-button" href="{{ route('admin.groups') }}">重置</a>
            @endif
            <a class="vi-button admin-create" href="{{ route('admin.group.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>创建角色组</a>
        </form>
        <p class="admin-count">共 {{ $groups->total() }} 个角色组</p>

        <x-table label="角色组列表" :columns="['ID', '名称', '是否默认', '是否为游客组', '图片审核', '原图保护', '水印' ,'用户数量', '策略数量', '操作']">
            @foreach($groups as $group)
            <tr data-id="{{ $group->id }}">
                <td class="px-6 py-4 whitespace-nowrap">{{ $group->id }}</td>
                <td class="px-6 py-4 whitespace-nowrap name">{{ $group->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $group->is_default ? 'text-green-500' : 'text-rose-500' }}">
                        <i class="text-lg fas fa-{{ $group->is_default ? 'check-circle' : 'times-circle' }}" aria-hidden="true"></i>
                        <span class="sr-only">{{ $group->is_default ? '是' : '否' }}</span>
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $group->is_guest ? 'text-green-500' : 'text-rose-500' }}">
                        <i class="text-lg fas fa-{{ $group->is_guest ? 'check-circle' : 'times-circle' }}" aria-hidden="true"></i>
                        <span class="sr-only">{{ $group->is_guest ? '是' : '否' }}</span>
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $group->configs->get('is_enable_scan') ? 'text-green-500' : 'text-rose-500' }}">
                        <i class="text-lg fas fa-{{ $group->configs->get('is_enable_scan') ? 'check-circle' : 'times-circle' }}" aria-hidden="true"></i>
                        <span class="sr-only">{{ $group->configs->get('is_enable_scan') ? '是' : '否' }}</span>
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $group->configs->get('is_enable_original_protection') ? 'text-green-500' : 'text-rose-500' }}">
                        <i class="text-lg fas fa-{{ $group->configs->get('is_enable_original_protection') ? 'check-circle' : 'times-circle' }}" aria-hidden="true"></i>
                        <span class="sr-only">{{ $group->configs->get('is_enable_original_protection') ? '是' : '否' }}</span>
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $group->configs->get('is_enable_watermark') ? 'text-green-500' : 'text-rose-500' }}">
                        <i class="text-lg fas fa-{{ $group->configs->get('is_enable_watermark') ? 'check-circle' : 'times-circle' }}" aria-hidden="true"></i>
                        <span class="sr-only">{{ $group->configs->get('is_enable_watermark') ? '是' : '否' }}</span>
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $group->users_count }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $group->strategies_count }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                    <a href="{{ route('admin.group.edit', ['id' => $group->id]) }}" class="text-indigo-600 hover:text-indigo-900">编辑</a>
                    @if(! $group->is_default && ! $group->is_guest)
                    <button type="button" data-operate="delete" data-delete-url="{{ route('admin.group.delete', ['id' => $group->id]) }}"
                                data-delete-title="删除角色组「{{ $group->name }}」？" data-delete-message="组内用户将移到系统默认组。"
                                class="text-red-600 hover:text-red-900">删除</button>
                    @endif
                </td>
            </tr>
            @endforeach
        </x-table>
        @if($groups->isEmpty())
            <x-no-data message="没有找到任何角色组"/>
        @else
            <div class="mt-4">
                {{ $groups->links() }}
            </div>
        @endif
    </div>

</x-app-layout>

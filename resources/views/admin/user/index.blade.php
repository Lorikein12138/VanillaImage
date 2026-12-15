@section('title', '用户管理')

@include('admin.workspace')

<x-app-layout>
    <div class="admin-workspace admin-list">
        <form id="search-form" role="search" class="admin-searchbar" action="{{ route('admin.users') }}" method="get">
            <input type="search" name="keywords" aria-label="搜索用户" placeholder="用户名或邮箱" value="{{ request('keywords') }}" />
            <select name="status" aria-label="筛选状态" class="text-sm rounded-md bg-white border-transparent focus:border-gray-500 focus:bg-white focus:ring-0">
                @foreach($statuses as $key => $status)
                    <option value="{{ $key }}" {{ request('status', -1) == $key ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
            </select>
            <button type="submit" class="vi-button vi-button-secondary"><i class="fas fa-search" aria-hidden="true"></i>搜索</button>
            @if(request()->filled('keywords') || request('status', -1) != -1)
                <a class="header-button" href="{{ route('admin.users') }}">重置</a>
            @endif
        </form>
        <p class="admin-count">共 {{ $users->total() }} 个用户</p>

        <x-table label="用户列表" :columns="['ID', '用户名', '邮箱', '角色组', '总容量', '剩余容量', '图片数量', '相册数量', '状态', '操作']">
            @foreach($users as $user)
            <tr data-id="{{ $user->id }}" data-json='{{ $user->toJson() }}'>
                <td class="px-6 py-4 whitespace-nowrap">{{ $user->id }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $user->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $user->email }}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="vi-badge">
                        {{ $user->group->name ?? '-' }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">{{ \App\Utils::formatSize($user->capacity * 1024) }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ \App\Utils::formatSize(($user->capacity - $user->images_sum_size) * 1024) }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $user->image_num }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $user->album_num }}</td>
                <td class="px-6 py-4 whitespace-nowrap"><span class="vi-badge {{ $user->status ? 'is-success' : 'is-warning' }}">{{ $user->status ? '正常' : '冻结' }}</span></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                    <button type="button" data-operate="detail" class="vi-table-link">详细</button>
                    <a href="{{ route('admin.user.edit', ['id' => $user->id]) }}" class="text-indigo-600 hover:text-indigo-900">编辑</a>
                    @if(Auth::user()->id != $user->id)
                        <button type="button" data-operate="delete" data-delete-url="{{ route('admin.user.delete', ['id' => $user->id]) }}"
                                data-delete-title="删除用户「{{ $user->name }}」？" data-delete-message="删除后无法恢复，该用户的图片会转为游客图片。"
                                class="text-red-600 hover:text-red-900">删除</button>
                    @endif
                </td>
            </tr>
            @endforeach
        </x-table>
        @if($users->isEmpty())
            <x-no-data message="没有找到任何用户"/>
        @else
            <div class="mt-4">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <x-modal id="user-modal" title="用户详情">
        <div id="modal-content"></div>
    </x-modal>

    <script type="text/html" id="user-tpl">
        <div class="flex w-full items-center justify-center py-4">
            <x-avatar url="__avatar__" />
        </div>
        <div class="relative rounded-md bg-white mb-8 overflow-hidden">
            <dl>
                <div class="bg-white px-2 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">用户名</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 truncate">__name__</dd>
                </div>
            </dl>
            <dl>
                <div class="bg-gray-50 px-2 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">邮箱</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 truncate">__email__</dd>
                </div>
            </dl>
            <dl>
                <div class="bg-white px-2 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">总容量</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 truncate">__capacity__</dd>
                </div>
            </dl>
            <dl>
                <div class="bg-gray-50 px-2 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">剩余容量</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 truncate">__surplus_capacity__</dd>
                </div>
            </dl>
            <dl>
                <div class="bg-white px-2 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">图片数量</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 truncate">__image_num__</dd>
                </div>
            </dl>
            <dl>
                <div class="bg-gray-50 px-2 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">相册数量</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 truncate">__album_num__</dd>
                </div>
            </dl>
            <dl>
                <div class="bg-white px-2 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">注册 IP</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 truncate">__registered_ip__</dd>
                </div>
            </dl>
            <dl>
                <div class="bg-gray-50 px-2 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">邮箱验证时间</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 truncate">__email_verified_at__</dd>
                </div>
            </dl>
            <dl>
                <div class="bg-white px-2 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">注册时间</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 truncate">__created_at__</dd>
                </div>
            </dl>
        </div>
    </script>

    @push('scripts')
        <script>
            let modal = Alpine.store('modal');

            $('[data-operate="detail"]').click(function () {
                let user = $(this).closest('tr').data('json');
                let html = $('#user-tpl').html()
                    .replace(/__avatar__/g, () => window.viEscapeHtml(user.avatar))
                    .replace(/__name__/g, () => window.viEscapeHtml(user.name))
                    .replace(/__email__/g, () => window.viEscapeHtml(user.email))
                    .replace(/__capacity__/g, utils.formatSize(user.capacity * 1024))
                    .replace(/__surplus_capacity__/g, utils.formatSize((user.capacity - user.images_sum_size) * 1024))
                    .replace(/__image_num__/g, user.image_num)
                    .replace(/__album_num__/g, user.album_num)
                    .replace(/__registered_ip__/g, () => window.viEscapeHtml(user.registered_ip || '-'))
                    .replace(/__status__/g, user.status === 1 ? '<span class="text-green-500">正常</span>' : '<span class="text-red-500">冻结</span>')
                    .replace(/__email_verified_at__/g, () => window.viAdminDate(user.email_verified_at))
                    .replace(/__created_at__/g, () => window.viAdminDate(user.created_at));

                $('#modal-content').html(html);

                modal.open('user-modal')
            });
        </script>
    @endpush

</x-app-layout>

@section('title', '系统控制台')

@include('admin.workspace')

<x-app-layout>
    @if(config('app.debug'))
        <p class="mt-4 p-2 rounded-md text-sm bg-red-500 text-white">
            <i class="fas fa-exclamation-triangle"></i>
            当前系统 debug 已被打开，敏感信息暴露在外，可能会被利用从而影响系统稳定性，生产环境中请务必关闭！
        </p>
    @endif
    <div class="admin-workspace admin-console">
        <h2 class="section-title">概览</h2>
        <div class="admin-metrics">
            <div class="flex justify-between rounded-md bg-white p-3 overflow-hidden shadow-custom">
                <div class="flex flex-col justify-between space-y-2 w-[80%]">
                    <p class="font-bold text-2xl text-red-700 truncate">
                        {{ \App\Utils::shortenNumber(\App\Models\Image::query()->count()) }}
                    </p>
                    <p class="text-md text-gray-600">图片数量</p>
                </div>
                <i class="fas fa-images metric-icon" aria-hidden="true"></i>
            </div>
            <div class="flex justify-between rounded-md bg-white p-3 overflow-hidden shadow-custom">
                <div class="flex flex-col justify-between space-y-2 w-[80%]">
                    <p class="font-bold text-2xl text-lime-700 truncate">
                        {{ \App\Utils::shortenNumber(\App\Models\Album::query()->count()) }}
                    </p>
                    <p class="text-md text-gray-600">相册数量</p>
                </div>
                <i class="fas fa-tags metric-icon" aria-hidden="true"></i>
            </div>
            <div class="flex justify-between rounded-md bg-white p-3 overflow-hidden shadow-custom">
                <div class="flex flex-col justify-between space-y-2 w-[80%]">
                    <p class="font-bold text-2xl text-blue-700 truncate">
                        {{ \App\Utils::shortenNumber(\App\Models\User::query()->count()) }}
                    </p>
                    <p class="text-md text-gray-600">用户数量</p>
                </div>
                <i class="fas fa-users metric-icon" aria-hidden="true"></i>
            </div>
            <div class="flex justify-between rounded-md bg-white p-3 overflow-hidden shadow-custom">
                <div class="flex flex-col justify-between space-y-2 w-[80%]">
                    <p class="font-bold text-2xl text-cyan-700 truncate">
                        {{ \App\Utils::formatSize(\App\Models\Image::query()->sum('size') * 1024) }}
                    </p>
                    <p class="text-md text-gray-600">占用储存</p>
                </div>
                <i class="fas fa-server metric-icon" aria-hidden="true"></i>
            </div>

            <div class="flex justify-between rounded-md bg-white p-3 overflow-hidden shadow-custom">
                <div class="flex flex-col justify-between space-y-2 w-[80%]">
                    <p class="font-bold text-2xl text-zinc-700 truncate">{{ \App\Utils::shortenNumber($numbers['today']) }}</p>
                    <p class="text-md text-gray-600">今日上传</p>
                </div>
                <i class="fas fa-upload metric-icon" aria-hidden="true"></i>
            </div>
            <div class="flex justify-between rounded-md bg-white p-3 overflow-hidden shadow-custom">
                <div class="flex flex-col justify-between space-y-2 w-[80%]">
                    <p class="font-bold text-2xl text-zinc-700 truncate">{{ \App\Utils::shortenNumber($numbers['yesterday']) }}</p>
                    <p class="text-md text-gray-600">昨日上传</p>
                </div>
                <i class="fas fa-upload metric-icon" aria-hidden="true"></i>
            </div>
            <div class="flex justify-between rounded-md bg-white p-3 overflow-hidden shadow-custom">
                <div class="flex flex-col justify-between space-y-2 w-[80%]">
                    <p class="font-bold text-2xl text-zinc-700 truncate">{{ \App\Utils::shortenNumber($numbers['week']) }}</p>
                    <p class="text-md text-gray-600">本周上传</p>
                </div>
                <i class="fas fa-upload metric-icon" aria-hidden="true"></i>
            </div>
            <div class="flex justify-between rounded-md bg-white p-3 overflow-hidden shadow-custom">
                <div class="flex flex-col justify-between space-y-2 w-[80%]">
                    <p class="font-bold text-2xl text-zinc-700 truncate">{{ \App\Utils::shortenNumber($numbers['month']) }}</p>
                    <p class="text-md text-gray-600">本月上传</p>
                </div>
                <i class="fas fa-upload metric-icon" aria-hidden="true"></i>
            </div>
        </div>

        <h2 class="section-title">近 30 天趋势</h2>
        <div id="chart" class="admin-chart"></div>

        <details class="admin-notes">
            <summary>系统环境</summary>
        <div class="relative rounded-md bg-white mb-8 overflow-hidden shadow-custom">
            <dl>
                <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">操作系统</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">
                        {{ php_uname() }}
                    </dd>
                </div>
                <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">运行环境</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">
                        {{ request()->server('SERVER_SOFTWARE') }}
                    </dd>
                </div>
                <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">PHP 版本</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">
                        {{ phpversion() }}
                    </dd>
                </div>
                <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">文件上传限制</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">
                        {{ ini_get("upload_max_filesize") }}
                    </dd>
                </div>
                <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">POST 数据最大限制</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">
                        {{ ini_get('post_max_size') }}
                    </dd>
                </div>
            </dl>
        </div>

        </details>
        <details class="admin-notes">
            <summary>软件信息</summary>
        <div class="relative rounded-md bg-white mb-8 overflow-hidden shadow-custom">
            <dl>
                <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">软件版本</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ config('app.release') }}</dd>
                </div>
                <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">官方网站</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">
                        <a target="_blank" rel="noopener noreferrer" class="hover:text-blue-500" href="https://github.com/Lorikein12138/VanillaImage">https://github.com/Lorikein12138/VanillaImage</a>
                    </dd>
                </div>
                <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">使用手册</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">
                        <a target="_blank" rel="noopener noreferrer" class="hover:text-blue-500" href="https://github.com/Lorikein12138/VanillaImage#readme">https://github.com/Lorikein12138/VanillaImage#readme</a>
                    </dd>
                </div>
                <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                    <dt class="text-sm font-medium text-gray-500">仓库地址</dt>
                    <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">
                        <a target="_blank" rel="noopener noreferrer" class="hover:text-blue-500" href="https://github.com/Lorikein12138/VanillaImage">https://github.com/Lorikein12138/VanillaImage</a>
                    </dd>
                </div>
            </dl>
        </div>
        </details>
    </div>

    @push('scripts')
        <script src="{{ asset('js/echarts/echarts.min.js') }}"></script>
        <script>
            $(function () {
                'use strict'
                let chartDom = document.getElementById('chart');
                let myChart = echarts.init(chartDom);
                let options;

                options = {
                    color: ['#9e472f', '#3d604c', '#7c4f20', '#655e81'],
                    textStyle: { color: '#62594e' },
                    aria: { enabled: true },
                    tooltip: {
                        trigger: 'axis', confine: true, backgroundColor: '#fffcf7', borderColor: '#ded5c8', textStyle: {color: '#28231d'}
                    },
                    legend: {
                        top: 8,
                        left: 10,
                        right: 110,
                        type: 'scroll',
                        data: @json($fields)
                    },
                    grid: {
                        top: 60,
                        left: 16,
                        right: 22,
                        bottom: '3%',
                        containLabel: true
                    },
                    toolbox: {
                        show: true,
                        feature: {
                            magicType: {
                                type: ["line", "bar"]
                            },
                            saveAsImage: {}
                        }
                    },
                    xAxis: {
                        type: 'category',
                        boundaryGap: false,
                        axisLabel: { formatter: value => value.slice(5), hideOverlap: true },
                        data: @json($dates)
                    },
                    yAxis: {
                        type: 'value',
                        minInterval: 1,
                    },
                    series: @json($datasets)
                };

                options && myChart.setOption(options);

                new ResizeObserver(() => myChart.resize()).observe(chartDom);
            })
        </script>
    @endpush

</x-app-layout>

<div class="vi-table-scroll" tabindex="0" role="region" aria-label="数据表格">
    <table class="vi-table">
        <thead>
            <tr>
                @foreach($columns as $column)
                    <th scope="col">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>

<ul class="space-y-0.5">
    @foreach (\App\Support\Navigasi::admin() as $item)
        @can($item['hak'])
            @php
                // admin.blog.index aktif juga di admin.blog.create/edit; rute tanpa ".index" dicocokkan persis
                $polaMenu = str_ends_with($item['rute'], '.index') ? \Illuminate\Support\Str::beforeLast($item['rute'], '.').'.*' : $item['rute'];
                if ($item['rute'] === 'admin.acara.index') {
                    $polaMenu = ['admin.acara.*', 'admin.peserta.*'];
                }
            @endphp
            <li><a href="{{ route($item['rute']) }}" @if (request()->routeIs($polaMenu)) aria-current="page" @endif><x-ikon :nama="$item['ikon']" class="size-4" />{{ $item['label'] }}</a></li>
        @endcan
    @endforeach
</ul>

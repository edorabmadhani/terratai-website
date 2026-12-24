<a href="{{ $karyaItem->url() }}" class="panel-kaca panel-kaca-hover group flex h-full flex-col overflow-hidden">
    @if ($karyaItem->foto)
        <img src="{{ $karyaItem->foto }}" alt="" width="640" height="400" class="aspect-[16/10] w-full object-cover" loading="lazy">
    @else
        <div class="pita grid h-32 w-full place-items-center" aria-hidden="true">
            <x-ikon :nama="\App\Support\Minat::semua()[$karyaItem->kategori]['ikon'] ?? 'rocket'" class="size-12 text-merek" />
        </div>
    @endif
    <div class="flex flex-1 flex-col p-6">
        @if ($karyaItem->kategori)<span class="text-xs text-merek">{{ \App\Support\Minat::semua()[$karyaItem->kategori]['singkat'] }}</span>@endif
        <h3 class="mt-2 text-xl font-semibold leading-snug text-white group-hover:text-sky-200">{{ $karyaItem->judul }}</h3>
        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-white/70">{{ $karyaItem->ringkasan }}</p>
        <p class="mt-auto pt-5 text-xs text-white/70">oleh {{ $karyaItem->pembuat?->namaPublik() }}</p>
    </div>
</a>

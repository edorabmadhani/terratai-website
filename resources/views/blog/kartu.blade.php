<a href="{{ $artikelItem->url() }}" class="panel-kaca panel-kaca-hover group flex h-full flex-col overflow-hidden">
    @if ($artikelItem->foto_sampul)
        <img src="{{ $artikelItem->foto_sampul }}" alt="" width="640" height="360" class="aspect-video w-full object-cover" loading="lazy">
    @else
        @include('blog.sampul-bawaan')
    @endif
    <div class="flex flex-1 flex-col p-6">
        <div class="flex flex-wrap items-center gap-2 text-xs text-white/70">
            <span>{{ $artikelItem->terbit_at->translatedFormat('j M Y') }}</span>
            @if ($artikelItem->kategori)<span>· {{ \App\Support\Minat::semua()[$artikelItem->kategori]['singkat'] }}</span>@endif
        </div>
        <h3 class="mt-3 text-xl font-semibold leading-snug text-white group-hover:text-sky-200">{{ $artikelItem->judul }}</h3>
        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-white/70">{{ $artikelItem->ringkasan }}</p>
        <p class="mt-auto pt-5 text-xs text-white/70">{{ $artikelItem->penulis?->namaPublik() ?? $situs->nama_komunitas }}</p>
    </div>
</a>

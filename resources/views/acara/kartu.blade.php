@php($sisa = $acaraItem->sisaKursi())
<a href="{{ $acaraItem->url() }}" class="panel-kaca panel-kaca-hover group flex h-full flex-col p-6">
    @if ($acaraItem->foto)
        {{-- Thumbnail poster utuh (object-contain) di atas versi buram dirinya sendiri: poster tegak tidak terpotong --}}
        @php($miniAcara = \App\Services\PemrosesFoto::mini($acaraItem->foto))
        <div class="relative -mx-6 -mt-6 mb-5 aspect-[16/9] overflow-hidden rounded-t-[inherit] border-b border-white/10 bg-black/40">
            <img src="{{ $miniAcara }}" alt="" aria-hidden="true" loading="lazy" decoding="async" class="absolute inset-0 size-full scale-110 object-cover opacity-50 blur-xl">
            <img src="{{ $miniAcara }}" alt="" loading="lazy" decoding="async" class="relative size-full object-contain">
        </div>
    @endif
    <div class="flex items-center justify-between gap-3">
        <span class="text-xs text-merek">{{ $acaraItem->mulai_at->translatedFormat('D, j M Y') }}</span>
        @if ($acaraItem->batal())
            <span class="rounded-full border border-red-400/30 bg-red-400/10 px-2.5 py-0.5 text-xs font-medium text-red-300">Dibatalkan</span>
        @else
            <span class="rounded-full border border-white/10 bg-white/5 px-2.5 py-0.5 text-xs font-medium text-white/70">{{ $acaraItem->hargaLabel() }}</span>
        @endif
    </div>
    <h3 class="mt-4 text-xl font-semibold leading-snug text-white group-hover:text-sky-200">{{ $acaraItem->judul }}</h3>
    <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-white/70">{{ $acaraItem->ringkasan }}</p>
    <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2 pt-6 text-xs text-white/70">
        <span class="inline-flex items-center gap-1.5"><x-ikon nama="{{ $acaraItem->format === 'online' ? 'monitor-play' : 'map-pin' }}" class="size-3.5" />{{ $acaraItem->formatLabel() }}</span>
        <span class="inline-flex items-center gap-1.5"><x-ikon nama="clock" class="size-3.5" />{{ $acaraItem->mulai_at->format('H.i') }} WIB</span>
        @if (($acaraItem->jumlah_peserta ?? 0) > 0 && ! $acaraItem->batal())
            <span class="inline-flex items-center gap-1.5 text-merek"><x-ikon nama="users-round" class="size-3.5" />{{ $acaraItem->jumlah_peserta }} sudah join</span>
        @endif
        @if ($sisa !== null && ! $acaraItem->batal())
            <span class="inline-flex items-center gap-1.5"><x-ikon nama="ticket" class="size-3.5" />{{ $sisa > 0 ? "Sisa {$sisa} kursi" : 'Kuota penuh' }}</span>
        @endif
    </div>
</a>

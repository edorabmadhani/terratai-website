{{--
    Hasil voting: batang per pilihan. $voting (dengan opsi), $total (jumlah pemilih), $pilihanSaya (list id, opsional),
    $suaraPerOpsi (Collection opsi_id => suara+user, hanya untuk pengurus pada voting tidak rahasia).
--}}
@php
    $jumlahSuara = max(1, $voting->opsi->sum('jumlah'));
    $teratas = $voting->opsi->max('jumlah');
    $bergambar = $voting->bergambar();
@endphp
<ul class="space-y-4" @if ($bergambar) data-galeri @endif>
    @foreach ($voting->opsi as $o)
        @php
            $persen = (int) round($o->jumlah / $jumlahSuara * 100);
        @endphp
        <li>
            <div class="flex items-center justify-between gap-3 text-sm">
                <span class="flex min-w-0 items-center gap-3 text-white">
                    @if ($o->gambar)
                        <a href="{{ $o->gambar }}" data-foto="{{ $o->label }}" class="shrink-0" aria-label="Perbesar gambar {{ $o->label }}"><img src="{{ $o->gambar }}" alt="" loading="lazy" class="size-12 rounded-lg object-cover"></a>
                    @endif
                    <span>{{ $o->label }}
                    @if (in_array($o->id, $pilihanSaya ?? [], true))<span class="status status--biru ml-1">Pilihanmu</span>@endif</span>
                </span>
                <span class="shrink-0 font-mono text-white/70">{{ $o->jumlah }} · {{ $persen }}%</span>
            </div>
            <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-white/[0.06]">
                <div class="h-full rounded-full {{ $o->jumlah > 0 && $o->jumlah === $teratas ? 'bg-gradient-to-r from-merek-tua to-merek' : 'bg-white/30' }} {{ \App\Support\Statistik::kelasLebar($o->jumlah, $jumlahSuara) }}"></div>
            </div>
            @if (isset($suaraPerOpsi) && ($suaraPerOpsi[$o->id] ?? collect())->isNotEmpty())
                <p class="mt-2 text-xs leading-relaxed text-white/70">
                    @foreach ($suaraPerOpsi[$o->id] as $s)
                        <a href="{{ route('admin.anggota.show', $s->user_id) }}" class="hover:text-white">{{ $s->user?->nama ?? 'Akun dihapus' }}</a>@if (! $loop->last), @endif
                    @endforeach
                </p>
            @endif
        </li>
    @endforeach
</ul>
@if ($bergambar)
    @include('partials.lightbox', ['labelLightbox' => 'Gambar pilihan'])
@endif
<p class="mt-4 font-mono text-xs text-white/70">{{ $total }} anggota sudah memilih{{ $voting->jenis === 'banyak' ? ' · persentase dihitung dari total suara' : '' }}</p>

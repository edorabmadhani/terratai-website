{{--
    Ubin Kecamatan: satu baris per kabupaten/kota, satu manik per kecamatan (data Kemendagri).
    Ubin menyala hanya untuk kecamatan dengan anggota >= ambang; sisanya tidak dibedakan (kosong / sedikit).
--}}
@if ($sebaran['baris'] === [])
    <p class="mt-8 text-sm text-white/70">Belum ada anggota yang mengisi domisili.</p>
@else
    <div class="mt-8 space-y-7">
        @foreach ($sebaran['baris'] as $b)
            <section aria-label="{{ $b['nama'] }}: {{ $b['terisi'] }} dari {{ $b['semua'] }} kecamatan sudah ada anggotanya">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <h3 class="font-judul text-lg text-white">{{ $b['nama'] }} <span class="text-xs text-white/70">{{ $b['jumlah'] ?? '<'.\App\Support\Sebaran::AMBANG }} anggota</span></h3>
                    <p class="text-xs text-merek">{{ $b['terisi'] }}/{{ $b['semua'] }} kecamatan
                        @if ($b['belum_pilih'])<span class="text-white/70"> · {{ $b['belum_pilih'] }} belum pilih kecamatan</span>@endif
                    </p>
                </div>
                <ul class="ubin-grup mt-3" aria-hidden="true">
                    @foreach ($b['ubin'] as $u)
                        <li @class(['ubin', 'ubin--'.$u['tingkat'], 'gel-butir' => $u['jumlah'] !== null])
                            @if ($u['jumlah'] !== null) data-kode="{{ $u['kode'] }}" data-jumlah="{{ $u['jumlah'] }}" @endif
                            data-ket="{{ $u['nama'] }}{{ $u['jumlah'] !== null ? ' · '.$u['jumlah'].' anggota' : ' · belum ramai' }}"
                            title="{{ $u['nama'] }}"></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
    @if ($sebaran['baris_lain'])
        <p class="mt-5 text-sm text-white/70">+ {{ $sebaran['baris_lain']['daerah'] }} kabupaten/kota lain ({{ $sebaran['baris_lain']['jumlah'] ?? '<'.\App\Support\Sebaran::AMBANG }} anggota).</p>
    @endif
    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-white/70">
        <span class="inline-flex items-center gap-2"><span class="ubin ubin--0"></span>belum ramai</span>
        <span class="inline-flex items-center gap-2"><span class="ubin ubin--1"></span>3–4</span>
        <span class="inline-flex items-center gap-2"><span class="ubin ubin--2"></span>5–9</span>
        <span class="inline-flex items-center gap-2"><span class="ubin ubin--3"></span>10+</span>
    </div>
    <p class="mt-3 min-h-5 text-sm text-white/70" data-sebaran-ket aria-live="polite">Ketuk titik untuk melihat nama kecamatannya.</p>
@endif

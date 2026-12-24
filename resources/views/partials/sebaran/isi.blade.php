{{--
    Isi sebaran anggota (diganti utuh saat pembaruan berkala). $sebaran dari App\Support\Sebaran::data(),
    $detail: false = peta Indonesia per provinsi (beranda), true = ubin kecamatan (dasbor). $idSvg unik per halaman.
--}}
@php
    $ambang = \App\Support\Sebaran::AMBANG;
@endphp
<div data-sebaran-isi>
    @if ($detail)
    <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div><dt class="label-mono">Anggota</dt><dd class="mt-1 font-judul text-3xl font-semibold text-white">{{ $sebaran['total'] }}</dd></div>
        <div><dt class="label-mono">Kabupaten/kota</dt><dd class="mt-1 font-judul text-3xl font-semibold text-white">{{ $sebaran['jumlah_kabupaten'] }}</dd></div>
            <div><dt class="label-mono">Kecamatan</dt><dd class="mt-1 font-judul text-3xl font-semibold text-white">{{ $sebaran['jumlah_kecamatan'] }}</dd></div>
        <div><dt class="label-mono">Baru minggu ini</dt><dd class="mt-1 font-judul text-3xl font-semibold text-merek">+{{ $sebaran['baru'] }}</dd></div>
    </dl>

        @include('partials.sebaran.ubin', ['sebaran' => $sebaran])
    @else
        @include('partials.sebaran.peta', ['sebaran' => $sebaran, 'idSvg' => $idSvg])
    @endif

    @if ($detail && $sebaran['teratas'] !== [])
        <h3 class="label-mono mt-8">Kecamatan teratas</h3>
        <ol class="mt-4 space-y-3">
            @foreach ($sebaran['teratas'] as $t)
                <li class="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-1.5 text-sm">
                    <span class="truncate text-white">{{ $t['nama'] }}@if ($t['induk'])<span class="text-white/70"> · {{ $t['induk'] }}</span>@endif</span>
                    <span class="tabular-nums text-white/70">{{ $t['jumlah'] }}</span>
                    <span class="col-span-2 h-1.5 overflow-hidden rounded-full bg-white/[0.06]"><span class="block h-full rounded-full bg-merek {{ \App\Support\Statistik::kelasLebar($t['jumlah'], $sebaran['teratas'][0]['jumlah']) }}"></span></span>
                </li>
            @endforeach
        </ol>
    @endif

    <p class="mt-8 flex flex-wrap items-center gap-x-4 gap-y-1 {{ $detail ? '' : 'justify-center text-center' }} text-xs text-white/70">
        <span class="inline-flex items-center gap-2"><span class="titik-live" aria-hidden="true"></span>Live · diperbarui <time data-sebaran-waktu>{{ now()->format('H.i') }}</time> WIB</span>
        <span>{{ $detail ? 'Titik menyala hanya untuk kecamatan dengan minimal '.$ambang.' anggota, agar tidak ada yang bisa ditebak lokasinya.' : 'Daerah dengan kurang dari '.$ambang.' anggota tidak ditampilkan angkanya.' }}</span>
        @if ($sebaran['belum_isi'] > 0)<span>{{ $sebaran['belum_isi'] }} anggota belum mengisi domisili.</span>@endif
    </p>
</div>

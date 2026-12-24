{{--
    Peta Indonesia: Banyumas sebagai pusat, satu simpul per provinsi yang punya anggota (App\Support\PetaIndonesia).
    Posisi lewat atribut SVG (bukan style inline → aman untuk CSP).
--}}
@php
    $peta = $sebaran['peta'];
    $jumlahSimpul = fn (?int $n) => $n !== null ? $n.' anggota' : 'ada anggota';
    $ketSimpul = fn (array $s) => ($s['chapter'] !== [] && $s['jumlah'] === null ? 'chapter' : $jumlahSimpul($s['jumlah']).($s['chapter'] !== [] ? ', chapter' : ''))
        .($s['chapter'] !== [] ? ' '.implode(', ', $s['chapter']) : '');
@endphp
@if (! $peta)
    <p class="mt-8 text-sm text-white/70">Belum ada anggota yang mengisi domisili.</p>
@else
    <svg viewBox="0 0 {{ \App\Support\PetaIndonesia::LEBAR }} {{ \App\Support\PetaIndonesia::TINGGI }}" class="peta h-auto w-full" role="img" aria-labelledby="{{ $idSvg }}-judul">
        <title id="{{ $idSvg }}-judul">Peta Indonesia dengan Banyumas sebagai pusat Terratai dan garis ke provinsi asal anggota. Rinciannya ada di daftar di bawah peta.</title>
        <path class="daratan" d="{{ \App\Support\PetaIndonesia::daratan() }}" />
        @foreach ($peta['simpul'] as $s)
            <path class="garis" d="{{ $s['garis'] }}" />
        @endforeach
        @foreach ($peta['simpul'] as $s)
            <g @class(['simpul gel-butir', 'simpul--chapter' => $s['chapter'] !== []]) data-kode="{{ $s['kode'] }}" data-jumlah="{{ $s['jumlah'] ?? 0 }}" data-ket="{{ $s['nama'] }}: {{ $ketSimpul($s) }}">
                <circle cx="{{ $s['x'] }}" cy="{{ $s['y'] }}" r="14" fill="transparent" />
                <circle cx="{{ $s['x'] }}" cy="{{ $s['y'] }}" r="{{ $s['r'] }}" class="simpul-badan" />
            </g>
        @endforeach
        <g class="pusat">
            <circle cx="{{ $peta['pusat']['x'] }}" cy="{{ $peta['pusat']['y'] }}" r="10" class="pusat-cincin" />
            <circle cx="{{ $peta['pusat']['x'] }}" cy="{{ $peta['pusat']['y'] }}" r="10" class="pusat-badan" />
            <path d="M{{ $peta['pusat']['x'] }} {{ $peta['pusat']['y'] + 11 }}V350" class="pusat-garis" />
            <text x="{{ $peta['pusat']['x'] }}" y="371" text-anchor="middle" class="pusat-nama">Banyumas</text>
            <text x="{{ $peta['pusat']['x'] }}" y="391" text-anchor="middle" class="pusat-ket">Pusat Terratai</text>
        </g>
    </svg>
    <p class="mt-3 min-h-6 text-center text-sm font-medium text-white" data-sebaran-ket aria-live="polite">Ketuk titik di peta untuk melihat provinsinya.</p>
    <ul class="mt-4 flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-white/75" aria-label="Provinsi asal anggota">
        <li><strong>Banyumas (pusat)</strong>: {{ $jumlahSimpul($peta['pusat']['jumlah']) }}</li>
        @foreach ($peta['simpul'] as $s)
            <li>{{ $s['nama'] }}: {{ $ketSimpul($s) }}</li>
        @endforeach
    </ul>
@endif

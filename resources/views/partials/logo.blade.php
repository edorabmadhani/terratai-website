<a href="{{ $tujuan ?? route('beranda') }}" class="flex items-center gap-1.5" aria-label="{{ $situs->nama_komunitas }} — beranda">
    @if ($situs->logo_gambar)
        <img src="{{ $situs->logo_gambar }}" alt="{{ $situs->logo_dengan_teks === '1' ? '' : $situs->nama_komunitas }}" height="32" width="120" class="h-8 w-auto max-w-40 object-contain">
    @else
        {{-- Berwarna di tema terang, putih di tema gelap (seperti di papan logo pembuatnya) --}}
        <img src="{{ asset('logo-terratai.svg') }}" alt="" width="36" height="36" class="lambang-warna size-9">
        @include('partials.teratai', ['kelas' => 'lambang-putih size-9'])
    @endif
    @if (! $situs->logo_gambar || $situs->logo_dengan_teks === '1')
        <span class="logo-teks">{{ $situs->nama_pendek }}</span>
    @endif
</a>

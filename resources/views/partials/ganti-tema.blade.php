{{-- Tombol ganti tema (butuh JS; tanpa JS situs selalu terang). Ikon yang tampil diatur CSS: --ikon-matahari / --ikon-bulan --}}
<button type="button" data-ganti-tema class="tombol-tema {{ $kelas ?? '' }}" aria-label="Ganti tema terang/gelap" title="Ganti tema terang/gelap">
    <x-ikon nama="sun" class="ikon-matahari size-[18px]" />
    <x-ikon nama="moon" class="ikon-bulan size-[18px]" />
</button>

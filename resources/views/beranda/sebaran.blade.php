<section id="sebaran" class="pita py-16 sm:py-24" aria-labelledby="judul-sebaran">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-5">
            <div class="max-w-2xl">
                <h2 id="judul-sebaran" class="judul-bagian">Berpusat di Banyumas, terbuka untuk Indonesia</h2>
                <p class="mt-4 leading-relaxed text-white/75">Terratai tumbuh dari Banyumas. Garis di peta menuju provinsi tempat anggota lain tinggal.</p>
            </div>
            <a href="{{ route('chapter') }}" class="tombol-kedua">Buka chapter di daerahmu</a>
        </div>
        @if ($sebaran)
            <div class="mt-10" data-sebaran data-url="{{ route('sebaran') }}" data-versi="{{ $sebaran['versi'] }}">
                @include('partials.sebaran.isi', ['sebaran' => $sebaran, 'detail' => false, 'idSvg' => 'sebaran-publik'])
            </div>
        @else
            <p class="mt-10 text-white/75">Peta sebaran tampil setelah {{ $situs->ambang_statistik }} anggota bergabung. <a href="{{ route('gabung') }}" class="tautan">Jadi salah satunya</a>.</p>
        @endif
    </div>
</section>

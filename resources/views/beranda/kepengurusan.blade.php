@php
    // Beranda: ringkasan (pengurus inti + koordinator divisi). Struktur lengkap di /pengurus.
    $ringkasPengurus = $pengurus->filter(fn ($j) => $j->koordinator)->values();
@endphp
@if ($ringkasPengurus->isNotEmpty())
    <section id="kepengurusan" class="pita py-16 sm:py-24" aria-labelledby="judul-kepengurusan">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <h2 id="judul-kepengurusan" class="judul-bagian">Pengurus pusat {{ $ringkasPengurus->first()->periode->nama }}</h2>
                <p class="mt-4 leading-relaxed text-white/75">Ada pertanyaan soal acara, kemitraan, atau keanggotaan? Hubungi pengurus sesuai bidangnya.</p>
            </div>

            <ul class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($ringkasPengurus as $pengurusItem)
                    {{-- Di HP cukup 3 pengurus inti; sisanya lewat tombol "Lihat semua pengurus" --}}
                    @include('partials.kartu-pengurus', ['kelas' => $loop->index >= 3 ? 'max-sm:hidden' : ''])
                @endforeach
            </ul>
            <div class="mt-8">
                <a href="{{ route('pengurus') }}" class="tombol-kedua">Lihat semua pengurus</a>
            </div>
        </div>
    </section>
@endif

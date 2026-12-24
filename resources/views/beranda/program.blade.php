@php
    // Program dari panel; bila belum diisi, tampilkan bentuk kegiatan umum
    $daftarProgram = $programUtama->isNotEmpty()
        ? $programUtama->map(fn ($p) => [$p->ikon, $p->nama, $p->ringkasan, $p->url()])->all()
        : [
            ['users', 'Meetup', 'Ketemu langsung, diskusi, lalu praktik bareng. Temanya diambil dari minat anggota.', null],
            ['monitor-play', 'Kelas online', 'Sesi lewat Zoom atau Meet, jadi bisa ikut dari kota mana pun.', null],
            ['laptop', 'Ngoprek', 'Bawa laptop dan bikin otomasi atau aplikasi kecil sampai jadi.', null],
            ['graduation-cap', 'Mentoring', 'Anggota yang lebih berpengalaman mendampingi yang baru mulai.', null],
        ];
@endphp
<section id="program" class="py-16 sm:py-24" aria-labelledby="judul-program">
    <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-[1fr_1.7fr] lg:gap-16">
        <div>
            <h2 id="judul-program" class="judul-bagian">Belajar dari nol, sampai bisa berkarya</h2>
            <p class="mt-4 leading-relaxed text-white/75">Tidak ada syarat jago. Isi minat dan levelmu saat bergabung, lalu pilih kegiatan yang cocok. Keanggotaan gratis; harga acara khusus selalu tertera di halamannya.</p>
            <a href="{{ route('program.index') }}" class="tombol-kedua mt-6">Lihat semua program</a>
            <a href="{{ route('gabung') }}" class="tautan mt-5 block font-semibold">Mau jadi pemateri? Daftar di sini</a>
        </div>
        <ul class="grid gap-x-10 sm:grid-cols-2">
            @foreach ($daftarProgram as [$ikonProgram, $namaProgram, $ketProgram, $urlProgram])
                <li class="flex gap-4 border-t border-white/15 py-6">
                    <x-ikon :nama="$ikonProgram" class="mt-1 size-6 shrink-0 text-aksen" />
                    <div>
                        <h3 class="text-xl">@if ($urlProgram)<a href="{{ $urlProgram }}" class="hover:text-merek">{{ $namaProgram }}</a>@else{{ $namaProgram }}@endif</h3>
                        <p class="mt-1.5 leading-relaxed text-white/75">{{ $ketProgram }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>

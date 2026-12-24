{{-- Bagian komentar. $objek: Karya/Artikel/Acara yang tampil publik; $komentarDaftar: Komentar::daftarUntuk($objek) --}}
@php
    $tipeKomentar = \App\Models\Komentar::tipeDari($objek);
    $penggunaKomentar = auth()->user();
@endphp
<section id="komentar" class="mt-16 scroll-mt-28" aria-labelledby="judul-komentar">
    <h2 id="judul-komentar" class="text-2xl">Komentar @if ($komentarDaftar->isNotEmpty())<span class="tabular-nums text-base text-white/70">({{ $komentarDaftar->count() }})</span>@endif</h2>
    <p class="mt-2 text-sm text-white/70">Berbagi pengalaman, pertanyaan, atau masukan. Tetap sopan dan jangan promosi.</p>

    @if ($komentarDaftar->isNotEmpty())
        <ol class="mt-6 space-y-4">
            @foreach ($komentarDaftar as $komentarItem)
                <li id="komentar-{{ $komentarItem->id }}" class="panel-kaca flex gap-3 p-4 sm:p-5">
                    @include('partials.avatar', ['orang' => $komentarItem->penulis, 'ukuran' => 'size-9 text-sm shrink-0', 'px' => 36, 'publik' => true])
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline gap-x-2 text-sm">
                            @if ($komentarItem->penulis->urlProfil())
                                <a href="{{ $komentarItem->penulis->urlProfil() }}" class="text-white hover:text-sky-200">{{ $komentarItem->penulis->namaPublik() }}</a>
                            @else
                                <span class="text-white">{{ $komentarItem->penulis->namaPublik() }}</span>
                            @endif
                            <time datetime="{{ $komentarItem->created_at->toAtomString() }}" class="text-xs text-white/70">{{ $komentarItem->created_at->translatedFormat('j M Y H.i') }}</time>
                        </div>
                        <p class="mt-1.5 whitespace-pre-line break-words text-white/75">{{ $komentarItem->isi }}</p>
                    </div>
                    @can('hapus-komentar', $komentarItem)
                        <form method="POST" action="{{ route('saya.komentar.hapus', $komentarItem) }}" data-konfirmasi="Hapus komentar ini?" class="shrink-0">
                            @csrf @method('DELETE')
                            <button type="submit" class="tombol-kecil">Hapus<span class="sr-only"> komentar dari {{ $komentarItem->penulis->namaPublik() }}</span></button>
                        </form>
                    @endcan
                </li>
            @endforeach
        </ol>
    @else
        <p class="mt-6 text-white/70">Belum ada komentar. Jadilah yang pertama berbagi.</p>
    @endif

    <div class="mt-8">
        @if (! $penggunaKomentar)
            <div class="panel-kaca flex flex-wrap items-center justify-between gap-3 p-5">
                <p class="text-white/70">Masuk sebagai anggota untuk ikut berkomentar.</p>
                <a href="{{ route('masuk') }}" class="tombol-kecil">Masuk dengan Google</a>
            </div>
        @elseif (! $penggunaKomentar->profilLengkap())
            <div class="panel-kaca flex flex-wrap items-center justify-between gap-3 p-5">
                <p class="text-white/70">Lengkapi profilmu dulu untuk ikut berkomentar.</p>
                <a href="{{ route('saya.profil.awal') }}" class="tombol-kecil">Lengkapi profil</a>
            </div>
        @else
            <form method="POST" action="{{ route('saya.komentar.kirim', ['tipe' => $tipeKomentar, 'slug' => $objek->slug]) }}" class="panel-kaca space-y-3 p-5">
                @csrf
                <x-bidang nama="isi" label="Tulis komentar" tipe="textarea" rows="3" wajib minlength="2" :maxlength="\App\Models\Komentar::MAKS_KARAKTER" :bantuan="'Maks. '.\App\Models\Komentar::MAKS_KARAKTER.' karakter. Tautan tampil sebagai teks biasa.'" />
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs text-white/70">Tampil dengan nama {{ $penggunaKomentar->namaPublik() }}.</p>
                    <button type="submit" class="tombol-utama">Kirim komentar</button>
                </div>
            </form>
        @endif
    </div>
</section>

@extends('layouts.admin')

@section('title', 'Foto kegiatan '.$acara->judul)

@section('isi')
    <a href="{{ route('admin.acara.index') }}" class="text-sm text-white/70 hover:text-white">← Semua acara</a>
    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl">Foto kegiatan</h1>
            <p class="mt-1 text-sm text-white/70">{{ $acara->judul }} · {{ $acara->waktuLabel() }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.peserta.index', $acara) }}" class="tombol-kecil">Peserta</a>
            @if ($acara->status !== 'draf')<a href="{{ $acara->url() }}" class="tombol-kecil" target="_blank">Lihat halaman acara</a>@endif
        </div>
    </div>

    <form method="POST" action="{{ route('admin.acara.foto.simpan', $acara) }}" enctype="multipart/form-data" class="panel-kaca mt-8 p-6"
          data-unggah-foto data-maks-kb="{{ \App\Services\PemrosesFoto::maksKb() }}">
        @csrf
        <label for="foto-kegiatan" data-zona-foto class="flex cursor-pointer flex-col items-center gap-3 rounded-2xl border border-dashed border-white/20 px-6 py-10 text-center transition hover:border-merek/60 hover:bg-white/[0.03] focus-within:border-merek/60 focus-within:bg-white/[0.03]">
            <x-ikon nama="image-up" class="size-8 text-merek" />
            <span class="text-white">Pilih foto atau seret ke sini</span>
            <span class="max-w-xl text-sm text-white/70">
                Bisa juga <strong class="text-white/80">tempel langsung</strong>: klik kanan gambar di browser → <em>Salin gambar</em> (Copy image), lalu tekan Ctrl+V (Mac: ⌘V) di halaman ini.
            </span>
            <input id="foto-kegiatan" type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
        </label>
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button type="button" class="tombol-kecil hidden" data-tempel><x-ikon nama="copy" class="size-4" />Tempel dari clipboard</button>
            <button type="submit" class="tombol-utama" data-tanpa-js><x-ikon nama="upload" class="size-4" />Unggah</button>
            <p class="text-xs text-white/70">JPG, PNG, atau WebP, maks. {{ \App\Services\PemrosesFoto::maksLabel() }} per foto (foto lebih besar diperkecil otomatis). {{ $daftar->count() }}/{{ \App\Models\FotoAcara::MAKS_PER_ACARA }} foto.</p>
        </div>
        <ul class="mt-4 space-y-1 text-sm" data-antrean aria-live="polite"></ul>
    </form>

    <p class="mt-4 text-xs text-white/70">Foto tampil publik di halaman acara. Hapus foto jika ada peserta yang keberatan wajahnya terlihat.</p>

    <section class="mt-10">
        <h2 class="text-xl">Galeri ({{ $daftar->count() }})</h2>
        @if ($daftar->isEmpty())
            <p class="mt-4 text-sm text-white/70">Belum ada foto kegiatan.</p>
        @else
            <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5" data-galeri>
                @foreach ($daftar as $f)
                    <li class="overflow-hidden rounded-xl border border-white/10 bg-white/[0.03]">
                        <a href="{{ $f->path }}">
                            <img src="{{ $f->mini }}" alt="Foto kegiatan {{ $loop->iteration }}" width="{{ $f->lebar }}" height="{{ $f->tinggi }}" loading="lazy" class="aspect-square w-full object-cover">
                        </a>
                        <form method="POST" action="{{ route('admin.acara.foto.hapus', $f) }}" data-konfirmasi="Hapus foto ini dari galeri? Berkasnya ikut dihapus permanen." class="p-2">
                            @csrf @method('DELETE')
                            <button type="submit" class="tombol-kecil w-full justify-center !border-red-400/35 !bg-red-400/10 !text-red-200 hover:!bg-red-400/20">Hapus</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            @include('partials.lightbox')
        @endif
    </section>
@endsection

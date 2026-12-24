@extends('layouts.admin')

@section('title', $artikel->exists ? 'Ubah tulisan' : 'Tulisan baru')

@section('isi')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl">{{ $artikel->exists ? 'Ubah tulisan' : 'Tulisan baru' }}</h1>
            @if ($artikel->exists)
                <p class="mt-1 text-sm text-white/70">Oleh {{ $artikel->penulis?->nama ?? '—' }} · <span class="status">{{ $artikel->statusLabel() }}</span></p>
            @endif
        </div>
        @if ($artikel->sudahTerbit())<a href="{{ $artikel->url() }}" class="tombol-kecil" target="_blank">Lihat di situs</a>@elseif ($artikel->exists)<a href="{{ route('saya.tulisan.pratinjau', $artikel) }}" class="tombol-kecil" target="_blank">Pratinjau versi tersimpan</a>@endif
    </div>

    @if ($artikel->status === 'menunggu')
        <div class="panel-kaca mt-6 flex flex-col gap-4 p-5 lg:flex-row lg:items-end">
            <form method="POST" action="{{ route('admin.blog.setujui', $artikel) }}">@csrf @method('PATCH')<button type="submit" class="tombol-utama">Setujui & terbitkan</button></form>
            <form method="POST" action="{{ route('admin.blog.tolak', $artikel) }}" class="flex flex-1 gap-2">
                @csrf @method('PATCH')
                <label class="sr-only" for="catatan-tolak">Catatan untuk penulis</label>
                <input id="catatan-tolak" name="catatan" class="input" placeholder="Catatan perbaikan untuk penulis" required minlength="5">
                <button type="submit" class="tombol-bahaya">Kembalikan</button>
            </form>
        </div>
    @endif

    <form method="POST" action="{{ $artikel->exists ? route('admin.blog.update', $artikel) : route('admin.blog.store') }}" enctype="multipart/form-data" class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        @csrf
        @if ($artikel->exists) @method('PUT') @endif
        <div class="panel-kaca space-y-5 p-6 xl:col-span-2">
            @include('blog.bidang-form', ['artikel' => $artikel])
        </div>
        <div class="space-y-6">
            <div class="panel-kaca space-y-5 p-6">
                <x-bidang nama="terbit_at" label="Tanggal terbit" tipe="datetime-local" :nilai="$artikel->terbit_at?->format('Y-m-d\TH:i')" bantuan="Masa depan = terjadwal. Kosong = sekarang." />
                <x-pilih nama="acara_id" label="Rekap dari acara (opsional)" :pilihan="$acara->mapWithKeys(fn ($a) => [$a->id => $a->mulai_at->format('j M Y').' — '.$a->judul])->all()" :nilai="$artikel->acara_id" kosong="—" />
            </div>
            <div class="flex flex-col gap-2">
                <button type="submit" name="aksi" value="terbit" class="tombol-utama">Terbitkan / jadwalkan</button>
                <button type="submit" name="aksi" value="draf" class="tombol-kecil justify-center">Simpan sebagai draf</button>
                <button type="submit" formaction="{{ route('saya.tulisan.pratinjau-form', $artikel->exists ? ['dari' => $artikel->id] : []) }}" formtarget="_blank" formnovalidate class="tombol-kecil justify-center"><x-ikon nama="eye" class="size-4" />Pratinjau</button>
                <p class="text-xs text-white/70">Pratinjau dibuka di tab baru dan tidak menyimpan apa pun.</p>
            </div>
        </div>
    </form>

    @if ($artikel->exists)
        <form method="POST" action="{{ route('admin.blog.destroy', $artikel) }}" class="mt-10" data-konfirmasi="Hapus tulisan ini?">
            @csrf @method('DELETE')
            <button type="submit" class="tombol-bahaya">Hapus tulisan</button>
        </form>
    @endif
@endsection

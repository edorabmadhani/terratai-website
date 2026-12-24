@extends('layouts.admin')

@section('title', 'Moderasi karya')

@section('isi')
    <h1 class="text-3xl">Moderasi karya</h1>
    <nav class="mt-6 flex flex-wrap gap-2" aria-label="Status karya">
        @foreach (\App\Models\Karya::LABEL as $nilaiS => $labelS)
            <a href="{{ route('admin.karya.index', ['status' => $nilaiS]) }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => $status === $nilaiS])>{{ $labelS }}</a>
        @endforeach
    </nav>
    <div class="mt-6 space-y-4">
        @forelse ($daftar as $k)
            <article class="panel-kaca grid grid-cols-1 gap-5 p-5 lg:grid-cols-[10rem_1fr_auto]">
                @if ($k->foto)
                    <img src="{{ $k->foto }}" alt="" width="160" height="100" class="aspect-[16/10] w-full rounded-lg object-cover">
                @else
                    <div class="peta-grid hidden aspect-[16/10] rounded-lg bg-white/[0.02] lg:block"></div>
                @endif
                <div class="min-w-0">
                    <p class="text-lg text-white">{{ $k->judul }}</p>
                    <p class="text-xs text-white/70">oleh {{ $k->pembuat?->nama }} · {{ $k->updated_at->diffForHumans() }}{{ $k->kategori ? ' · '.\App\Support\Minat::semua()[$k->kategori]['singkat'] : '' }}</p>
                    <p class="mt-2 text-sm text-white/70">{{ $k->ringkasan }}</p>
                    @if ($k->tautan)<a href="{{ $k->tautan }}" class="mt-2 inline-block break-all text-xs text-merek" rel="noopener nofollow" target="_blank">{{ $k->tautan }}</a>@endif
                    @if ($k->deskripsi)
                        <details class="mt-2 text-sm"><summary class="cursor-pointer text-white/70">Cerita lengkap</summary><div class="isi-teks mt-2 text-sm">{!! \App\Support\TeksRingan::html($k->deskripsi) !!}</div></details>
                    @endif
                    @if ($k->catatan_moderasi)<p class="mt-2 text-xs text-red-200">Catatan: {{ $k->catatan_moderasi }}</p>@endif
                    @include('partials.label-moderasi', ['hasilAi' => $hasilAi[$k->id] ?? null, 'tipe' => 'karya', 'id' => $k->id])
                </div>
                <div class="flex flex-col gap-2 lg:w-56">
                    @if ($k->status !== 'tayang')
                        <form method="POST" action="{{ route('admin.karya.setujui', $k) }}">@csrf @method('PATCH')<button type="submit" class="tombol-utama w-full">Setujui & tayangkan</button></form>
                    @endif
                    @if ($k->status !== 'ditolak')
                        <form method="POST" action="{{ route('admin.karya.tolak', $k) }}" class="space-y-2">
                            @csrf @method('PATCH')
                            <label class="sr-only" for="catatan-k{{ $k->id }}">Catatan untuk pembuat</label>
                            <input id="catatan-k{{ $k->id }}" name="catatan" class="input !min-h-10 text-xs" placeholder="Catatan perbaikan" required minlength="5">
                            <button type="submit" class="tombol-bahaya w-full">{{ $k->status === 'tayang' ? 'Turunkan' : 'Tolak' }}</button>
                        </form>
                    @endif
                    <div class="grid grid-cols-2 gap-2">
                        @if ($k->status === 'tayang')<a href="{{ $k->url() }}" class="tombol-kecil col-span-2 justify-center" target="_blank">Lihat di etalase</a>@endif
                        <a href="{{ route('admin.karya.edit', $k) }}" class="tombol-kecil justify-center">Ubah</a>
                        <form method="POST" action="{{ route('admin.karya.destroy', $k) }}" data-konfirmasi="Hapus karya &quot;{{ $k->judul }}&quot; ? Karya hilang dari etalase dan fotonya ikut terhapus.">
                            @csrf @method('DELETE')
                            <button type="submit" class="tombol-kecil w-full justify-center !border-red-400/35 !bg-red-400/10 !text-red-200 hover:!bg-red-400/20">Hapus</button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="panel-kaca p-8 text-center text-white/70">Tidak ada karya di daftar ini.</div>
        @endforelse
    </div>
    {{ $daftar->links() }}
@endsection

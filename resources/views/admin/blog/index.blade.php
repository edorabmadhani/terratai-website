@extends('layouts.admin')

@section('title', 'Blog')

@section('isi')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">Blog</h1>
        <a href="{{ route('admin.blog.create') }}" class="tombol-utama"><x-ikon nama="pen-tool" class="size-4" />Tulis</a>
    </div>
    <nav class="mt-6 flex flex-wrap gap-2" aria-label="Status tulisan">
        <a href="{{ route('admin.blog.index') }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => ! $status])>Semua</a>
        @foreach (\App\Models\Artikel::LABEL as $nilaiS => $labelS)
            <a href="{{ route('admin.blog.index', ['status' => $nilaiS]) }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => $status === $nilaiS])>{{ $labelS }}@if ($nilaiS === 'menunggu' && $menunggu) <span class="rounded-full bg-merek px-1.5 tabular-nums text-[0.65rem] text-latar">{{ $menunggu }}</span>@endif</a>
        @endforeach
    </nav>
    <div class="panel-kaca mt-6 overflow-x-auto">
        <table class="tabel">
            <thead><tr><th>Judul</th><th>Penulis</th><th>Status</th><th>Terbit</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @forelse ($daftar as $a)
                    <tr>
                        <td class="max-w-md"><p class="text-white">{{ $a->judul }}</p>@if ($a->catatan_moderasi)<p class="text-xs text-red-200">{{ $a->catatan_moderasi }}</p>@endif
                            @if ($a->user_id && $a->penulis?->tingkat() < 2 || $hasilAi->has($a->id))@include('partials.label-moderasi', ['hasilAi' => $hasilAi[$a->id] ?? null, 'tipe' => 'artikel', 'id' => $a->id])@endif
                        </td>
                        <td class="whitespace-nowrap">{{ $a->penulis?->nama ?? '—' }}</td>
                        <td><span @class(['status', 'status--hijau' => $a->sudahTerbit(), 'status--kuning' => $a->status === 'menunggu' || $a->statusLabel() === 'Terjadwal', 'status--merah' => $a->status === 'ditolak'])>{{ $a->statusLabel() }}</span></td>
                        <td class="whitespace-nowrap text-xs">{{ $a->terbit_at?->translatedFormat('j M Y H.i') ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right">
                            @if ($a->status === 'menunggu')
                                <form method="POST" action="{{ route('admin.blog.setujui', $a) }}" class="inline">@csrf @method('PATCH')<button type="submit" class="tombol-utama !min-h-9">Setujui</button></form>
                            @endif
                            <a href="{{ route('admin.blog.edit', $a) }}" class="tombol-kecil">{{ $a->status === 'menunggu' ? 'Tinjau' : 'Ubah' }}</a>
                            @if ($a->sudahTerbit())<a href="{{ $a->url() }}" class="tombol-kecil" target="_blank">Lihat</a>@else<a href="{{ route('saya.tulisan.pratinjau', $a) }}" class="tombol-kecil" target="_blank">Pratinjau</a>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-white/70">Belum ada tulisan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftar->links() }}
@endsection

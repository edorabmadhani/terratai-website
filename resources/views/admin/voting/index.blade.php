@extends('layouts.admin')

@section('title', 'Voting')

@section('isi')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl">Voting</h1>
            <p class="mt-2 text-sm text-white/70">Hanya anggota (profil lengkap) yang bisa memilih dan melihat hasil. Bagikan tautan voting ke grup WhatsApp anggota.</p>
        </div>
        <a href="{{ route('admin.voting.create') }}" class="tombol-utama"><x-ikon nama="vote" class="size-4" />Voting baru</a>
    </div>

    <div class="mt-8 space-y-4">
        @forelse ($daftar as $v)
            <article class="panel-kaca flex flex-col gap-4 p-5 lg:flex-row lg:items-center">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span @class(['status', 'status--hijau' => $v->dibuka(), 'status--kuning' => $v->status === 'draf'])>{{ $v->statusLabel() }}</span>
                        @if ($v->rahasia)<span class="status"><x-ikon nama="lock" class="size-3" />Rahasia</span>@endif
                        <span class="tabular-nums text-xs text-white/70">{{ $v->mulai_at?->translatedFormat('j M') }} – {{ $v->selesai_at?->translatedFormat('j M Y H.i') }}</span>
                    </div>
                    <p class="mt-2 text-white">{{ $v->judul }}</p>
                    <p class="mt-1 text-sm text-white/70">{{ $v->pemilih_count }} dari {{ $jumlahAnggota }} anggota memilih ({{ $jumlahAnggota ? round($v->pemilih_count / $jumlahAnggota * 100) : 0 }}%) · teratas: {{ $v->opsi->sortByDesc('jumlah')->first()?->jumlah ? $v->opsi->sortByDesc('jumlah')->first()->label : '—' }}</p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    @if ($v->status === 'terbit')
                        <button type="button" class="tombol-kecil" data-salin="{{ $v->url() }}"><x-ikon nama="link" class="size-4" /><span data-salin-label>Salin tautan</span></button>
                    @endif
                    <a href="{{ route('admin.voting.edit', $v) }}" class="tombol-kecil">Hasil & ubah</a>
                </div>
            </article>
        @empty
            <div class="panel-kaca p-8 text-center text-white/70">Belum ada voting. Buat yang pertama, misalnya untuk memilih topik meetup berikutnya.</div>
        @endforelse
    </div>
    {{ $daftar->links() }}
@endsection

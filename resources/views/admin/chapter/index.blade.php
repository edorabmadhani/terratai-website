@extends('layouts.admin')

@section('title', 'Chapter')

@section('isi')
    <h1 class="text-3xl">Chapter</h1>
    <p class="mt-2 max-w-2xl text-sm text-white/70">Pengajuan dari <a href="{{ route('chapter') }}" class="tautan" target="_blank">/chapter</a>. Yang disetujui langsung tampil di halaman itu dan di peta beranda. Pengaju mendapat email untuk setiap keputusan.</p>
    <nav class="mt-6 flex flex-wrap gap-2" aria-label="Status chapter">
        <a href="{{ route('admin.chapter.index') }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => ! $status])>Semua</a>
        @foreach (\App\Models\Chapter::STATUS as $nilaiS => $labelS)
            <a href="{{ route('admin.chapter.index', ['status' => $nilaiS]) }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => $status === $nilaiS])>{{ $labelS }}@if ($nilaiS === 'diajukan' && $jumlahBaru) ({{ $jumlahBaru }})@endif</a>
        @endforeach
    </nav>
    @error('status')<div class="pesan pesan--galat mt-6" role="alert">{{ $message }}</div>@enderror
    @error('pesan')<div class="pesan pesan--galat mt-6" role="alert">{{ $message }}</div>@enderror

    <div class="mt-6 space-y-4">
        @forelse ($daftar as $c)
            <article class="panel-kaca grid grid-cols-1 gap-6 p-6 xl:grid-cols-[1fr_20rem]">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <span @class(['status', 'status--kuning' => $c->status === 'diajukan', 'status--hijau' => $c->status === 'disetujui', 'status--merah' => $c->status === 'ditolak'])>{{ $c->statusLabel() }}</span>
                        <span class="text-xs text-white/70">{{ $c->created_at->translatedFormat('j M Y H.i') }}</span>
                    </div>
                    <h2 class="mt-3 text-xl">{{ $c->namaDaerah() }}, {{ $c->namaProvinsi() }}</h2>
                    <p class="mt-1 text-sm text-white/70">{{ $c->pengaju?->nama ?? 'Akun dihapus' }} · perkiraan {{ $c->jumlah_peminat }} peminat</p>
                    @can('lihat-data-pribadi')
                        @if ($c->pengaju)<p class="mt-1 text-sm text-white/70"><a href="mailto:{{ $c->pengaju->email }}" class="tautan">{{ $c->pengaju->email }}</a>@if ($c->pengaju->wa) · <a href="https://wa.me/{{ $c->pengaju->wa }}" class="tautan" rel="noopener" target="_blank">{{ $c->pengaju->wa }}</a>@endif</p>@endif
                    @endcan
                    <h3 class="mt-4 text-sm font-semibold">Alasan</h3>
                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-white/75">{{ $c->alasan }}</p>
                    <h3 class="mt-4 text-sm font-semibold">Rencana kegiatan pertama</h3>
                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-white/75">{{ $c->rencana }}</p>
                    @if ($c->diputuskan_at)
                        <p class="mt-4 text-sm text-white/70">Diputuskan {{ $c->penangan?->nama ?? 'pengurus' }}, {{ $c->diputuskan_at->translatedFormat('j M Y') }}@if ($c->pesan): {{ $c->pesan }}@endif</p>
                    @endif
                </div>
                @if ($pilihanStatus = \App\Services\LayananChapter::pilihan($c))
                    <form method="POST" action="{{ route('admin.chapter.putuskan', $c) }}" class="space-y-3" data-konfirmasi="Simpan keputusan untuk {{ $c->namaDaerah() }}? Pengaju langsung dikabari lewat email.">
                        @csrf @method('PATCH')
                        <label class="label" for="status-{{ $c->id }}">Keputusan</label>
                        <select id="status-{{ $c->id }}" name="status" class="input" required>
                            @foreach ($pilihanStatus as $nilaiP)
                                <option value="{{ $nilaiP }}">{{ ['disetujui' => 'Setujui', 'ditolak' => 'Belum disetujui', 'nonaktif' => 'Nonaktifkan'][$nilaiP] }}</option>
                            @endforeach
                        </select>
                        <label class="label" for="pesan-{{ $c->id }}">Pesan untuk pengaju</label>
                        <textarea id="pesan-{{ $c->id }}" name="pesan" rows="3" class="input" maxlength="500" aria-describedby="bantuan-{{ $c->id }}"></textarea>
                        <p id="bantuan-{{ $c->id }}" class="bantuan">Wajib diisi kecuali disetujui.</p>
                        <button type="submit" class="tombol-utama">Simpan keputusan</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="panel-kaca p-8 text-center text-white/70">Belum ada pengajuan{{ $status ? ' dengan status ini' : '' }}.</div>
        @endforelse
    </div>
    {{ $daftar->links() }}
@endsection

@extends('layouts.admin')

@section('title', 'Kemitraan')

@section('isi')
    <h1 class="text-3xl">Pengajuan kemitraan</h1>
    <p class="mt-2 text-sm text-white/70">Dari form publik <a href="{{ route('kemitraan') }}" class="tautan" target="_blank">/kemitraan</a>. Admin mendapat email setiap ada pengajuan baru.</p>
    <nav class="mt-6 flex flex-wrap gap-2" aria-label="Status pengajuan">
        <a href="{{ route('admin.kemitraan.index') }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => ! $status])>Semua</a>
        @foreach (\App\Models\PermintaanKemitraan::STATUS as $nilaiS => $labelS)
            <a href="{{ route('admin.kemitraan.index', ['status' => $nilaiS]) }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => $status === $nilaiS])>{{ $labelS }}@if ($nilaiS === 'baru' && $jumlahBaru) <span class="rounded-full bg-merek px-1.5 tabular-nums text-[0.65rem] text-latar">{{ $jumlahBaru }}</span>@endif</a>
        @endforeach
    </nav>

    <div class="mt-6 space-y-4">
        @forelse ($daftar as $p)
            <article class="panel-kaca grid grid-cols-1 gap-6 p-6 xl:grid-cols-[1fr_20rem]">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span @class(['status', 'status--kuning' => $p->status === 'baru', 'status--biru' => $p->status === 'diproses', 'status--hijau' => $p->status === 'selesai', 'status--merah' => $p->status === 'ditolak'])>{{ $p->statusLabel() }}</span>
                        <span class="tabular-nums text-xs text-white/70">{{ $p->created_at->translatedFormat('j M Y H.i') }}</span>
                    </div>
                    <h2 class="mt-3 text-xl">{{ $p->lembaga }} <span class="text-sm text-white/70">· {{ $p->jenis_lembaga }}</span></h2>
                    <p class="mt-1 text-sm text-white/70">{{ $p->nama }} · <a href="mailto:{{ $p->email }}" class="tautan">{{ $p->email }}</a>@if ($p->wa) · <a href="https://wa.me/{{ $p->wa }}" class="tautan" rel="noopener" target="_blank">{{ $p->wa }}</a>@endif</p>
                    <ul class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($p->kebutuhanLabel() as $labelKebutuhan)
                            <li class="status">{{ $labelKebutuhan }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-white/75">{{ $p->pesan }}</p>
                </div>
                <form method="POST" action="{{ route('admin.kemitraan.update', $p) }}" class="space-y-3">
                    @csrf @method('PATCH')
                    <label class="label" for="status-{{ $p->id }}">Status</label>
                    <select id="status-{{ $p->id }}" name="status" class="input">
                        @foreach (\App\Models\PermintaanKemitraan::STATUS as $nilaiS => $labelS)
                            <option value="{{ $nilaiS }}" @selected($p->status === $nilaiS)>{{ $labelS }}</option>
                        @endforeach
                    </select>
                    <label class="label" for="catatan-{{ $p->id }}">Catatan internal</label>
                    <textarea id="catatan-{{ $p->id }}" name="catatan_internal" rows="3" class="input" maxlength="2000" placeholder="Hasil telepon, tindak lanjut, siapa yang pegang">{{ $p->catatan_internal }}</textarea>
                    @if ($p->penangan)<p class="text-xs text-white/70">Terakhir ditangani {{ $p->penangan->nama }}, {{ $p->updated_at->diffForHumans() }}</p>@endif
                    <div class="flex items-center justify-between gap-2">
                        <button type="submit" class="tombol-utama">Simpan</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.kemitraan.destroy', $p) }}" class="xl:col-span-2" data-konfirmasi="Hapus pengajuan dari {{ $p->lembaga }} (misal spam)?">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-xs text-white/70 hover:text-red-300">Hapus (spam)</button>
                </form>
            </article>
        @empty
            <div class="panel-kaca p-8 text-center text-white/70">Belum ada pengajuan{{ $status ? ' dengan status ini' : '' }}.</div>
        @endforelse
    </div>
    {{ $daftar->links() }}
@endsection

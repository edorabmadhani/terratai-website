@extends('layouts.admin')

@section('title', 'Pembayaran')

@section('isi')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">Pembayaran</h1>
        @can('ekspor-data')<a href="{{ route('admin.pembayaran.ekspor') }}" class="tombol-kecil"><x-ikon nama="file-text" class="size-4" />Ekspor CSV</a>@endcan
    </div>
    <p class="mt-2 max-w-3xl text-sm text-white/70">Cocokkan nominal unik di mutasi rekening dengan kolom <strong>Total</strong>, lalu klik <strong>Lunas</strong>. Peserta langsung dikabari dan kursinya dikunci.</p>

    <div class="mt-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <nav class="flex flex-wrap gap-2" aria-label="Tab pembayaran">
            @foreach (\App\Http\Controllers\Admin\PembayaranController::TAB as $nilaiTab => $labelTab)
                <a href="{{ route('admin.pembayaran.index', ['tab' => $nilaiTab]) }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => $tab === $nilaiTab])>{{ $labelTab }}@if (isset($jumlah[$nilaiTab]) && $jumlah[$nilaiTab]) <span class="rounded-full bg-merek px-1.5 tabular-nums text-[0.65rem] text-latar">{{ $jumlah[$nilaiTab] }}</span>@endif</a>
            @endforeach
        </nav>
        <form method="GET" class="flex gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label for="cari" class="sr-only">Cari nama, email, atau nominal</label>
            <input id="cari" name="cari" value="{{ $cari }}" class="input !min-h-10 w-56" placeholder="Nama / email / nominal">
            <button type="submit" class="tombol-kecil">Cari</button>
        </form>
    </div>

    <div class="mt-6 space-y-3">
        @forelse ($daftar as $p)
            <article class="panel-kaca grid grid-cols-1 gap-4 p-5 lg:grid-cols-[1fr_auto] lg:items-center">
                <div class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm sm:grid-cols-4">
                    <div class="col-span-2">
                        <p class="text-white">{{ $p->user?->nama ?? 'Anggota terhapus' }}</p>
                        <p class="text-xs text-white/70">{{ $p->pendaftaran?->acara?->judul }}</p>
                        <p class="tabular-nums text-xs text-white/70">{{ $p->nomor() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-white/70">Total</p>
                        <p class="tabular-nums text-lg text-white">{{ $p->totalLabel() }}</p>
                        <p class="text-xs text-white/70">kode {{ $p->kode_unik }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-white/70">{{ $p->status === 'menunggu' ? 'Batas bayar' : 'Status' }}</p>
                        <p class="text-white/80">{{ $p->status === 'menunggu' ? $p->batas_bayar_at->translatedFormat('j M H.i') : $p->statusLabel() }}</p>
                        @if ($p->bukti_diunggah_at)<p class="text-xs text-white/70">bukti {{ $p->bukti_diunggah_at->diffForHumans() }}</p>@endif
                        @if ($p->verifikator)<p class="text-xs text-white/70">oleh {{ $p->verifikator->nama }}</p>@endif
                    </div>
                </div>
                <div class="flex flex-wrap items-start gap-2 lg:justify-end">
                    @if ($p->bukti_berkas)
                        <a href="{{ route('admin.pembayaran.bukti', $p) }}" class="tombol-kecil" target="_blank" rel="noopener"><x-ikon nama="image" class="size-4" />Bukti</a>
                    @endif
                    @if (in_array($p->status, ['menunggu', 'kedaluwarsa'], true))
                        <form method="POST" action="{{ route('admin.pembayaran.lunas', $p) }}" data-konfirmasi="Tandai {{ $p->totalLabel() }} dari {{ $p->user?->nama }} sebagai LUNAS? Pastikan dana sudah masuk di mutasi.">
                            @csrf @method('PATCH')
                            <button type="submit" class="tombol-utama !min-h-10">Lunas</button>
                        </form>
                    @endif
                    @if ($p->status === 'menunggu' && $p->bukti_berkas)
                        <form method="POST" action="{{ route('admin.pembayaran.tolak', $p) }}" class="flex gap-2">
                            @csrf @method('PATCH')
                            <label class="sr-only" for="alasan-{{ $p->id }}">Alasan tolak bukti</label>
                            <input id="alasan-{{ $p->id }}" name="alasan" class="input !min-h-10 w-44 text-xs" placeholder="Alasan tolak bukti" required minlength="5">
                            <button type="submit" class="tombol-bahaya">Tolak</button>
                        </form>
                    @endif
                    @if ($p->status === 'minta_refund')
                        <form method="POST" action="{{ route('admin.pembayaran.dikembalikan', $p) }}" class="flex gap-2" data-konfirmasi="Dana {{ $p->totalLabel() }} sudah ditransfer balik ke {{ $p->user?->nama }}?">
                            @csrf @method('PATCH')
                            <label class="sr-only" for="catatan-{{ $p->id }}">Catatan refund</label>
                            <input id="catatan-{{ $p->id }}" name="catatan" class="input !min-h-10 w-44 text-xs" placeholder="Catatan (opsional)">
                            <button type="submit" class="tombol-utama !min-h-10">Sudah dikembalikan</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="panel-kaca p-8 text-center text-white/70">Tidak ada tagihan di tab ini.</div>
        @endforelse
    </div>
    {{ $daftar->links() }}
@endsection

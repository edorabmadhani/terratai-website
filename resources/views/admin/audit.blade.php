@extends('layouts.admin')

@section('title', 'Log audit')

@section('isi')
    <h1 class="text-3xl">Log audit</h1>
    <p class="mt-2 text-sm text-white/70">Catatan perubahan penting: peran, blokir, ekspor data, pembayaran, sertifikat, moderasi, acara. Tidak bisa diubah.</p>
    <nav class="mt-6 flex flex-wrap gap-2" aria-label="Saring aksi">
        @foreach (['' => 'Semua', 'anggota' => 'Anggota', 'ekspor' => 'Ekspor', 'pembayaran' => 'Pembayaran', 'sertifikat' => 'Sertifikat', 'acara' => 'Acara', 'karya' => 'Karya', 'blog' => 'Blog', 'pengaturan' => 'Pengaturan'] as $nilaiA => $labelA)
            <a href="{{ route('admin.audit', array_filter(['aksi' => $nilaiA])) }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => $aksi === $nilaiA])>{{ $labelA }}</a>
        @endforeach
    </nav>
    <div class="panel-kaca mt-6 overflow-x-auto">
        <table class="tabel">
            <thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Subjek</th><th>Data</th><th>IP</th></tr></thead>
            <tbody>
                @forelse ($daftar as $log)
                    <tr>
                        <td class="whitespace-nowrap text-xs">{{ $log->created_at->translatedFormat('j M Y H.i.s') }}</td>
                        <td class="whitespace-nowrap">{{ $log->pelaku?->nama ?? 'Sistem' }}</td>
                        <td class="whitespace-nowrap font-mono text-xs text-merek">{{ $log->aksi }}</td>
                        <td class="whitespace-nowrap text-xs">{{ $log->subjek_tipe }}{{ $log->subjek_id ? ' #'.$log->subjek_id : '' }}</td>
                        <td class="max-w-sm break-all font-mono text-xs text-white/70">{{ $log->data ? json_encode($log->data, JSON_UNESCAPED_UNICODE) : '' }}</td>
                        <td class="font-mono text-xs text-white/70">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-white/70">Belum ada catatan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftar->links() }}
@endsection

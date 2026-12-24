@extends('layouts.saya')

@section('title', 'Hapus akun | '.$situs->nama_pendek)

@section('isi-saya')
    <div class="mx-auto max-w-xl">
        <h1 class="text-3xl">Hapus akun</h1>
        <div class="panel-kaca mt-6 space-y-3 p-6 text-sm leading-relaxed text-white/70">
            <p>Yang terjadi saat akun dihapus:</p>
            <ul class="list-disc space-y-1 pl-5">
                <li>Nama, email, nomor WA, Instagram, jawaban survei, dan foto profil dihapus.</li>
                <li>Karya dan tulisan yang belum terbit ikut dihapus.</li>
                <li>Pendaftaran acara mendatang dibatalkan dan kursinya diberikan ke daftar tunggu. Jika masih ada pembayaran lunas atau refund berjalan, selesaikan dulu sebelum menghapus akun.</li>
                <li>Riwayat kehadiran dan pembayaran tetap disimpan <strong>tanpa identitas</strong> agar statistik dan pembukuan acara benar.</li>
                <li>Sertifikat yang sudah terbit tetap sah di halaman verifikasi.</li>
            </ul>
            <p>Penghapusan tidak bisa dibatalkan. Kamu tetap bisa mendaftar lagi kapan saja sebagai anggota baru.</p>
        </div>
        <form method="POST" action="{{ route('saya.hapus.proses') }}" class="mt-6 space-y-4" data-konfirmasi="Hapus akun secara permanen?">
            @csrf
            @method('DELETE')
            <x-bidang nama="konfirmasi" label="Ketik email akunmu untuk mengonfirmasi" :bantuan="auth()->user()->email" autocomplete="off" wajib />
            <div class="flex items-center gap-3">
                <button type="submit" class="tombol-bahaya">Hapus akun saya</button>
                <a href="{{ route('saya.profil') }}" class="tombol-kecil">Batal</a>
            </div>
        </form>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Masuk ke PWT AI | '.$situs->nama_pendek)
@section('robots', 'noindex, nofollow')

@section('isi')
    <section class="relative isolate overflow-hidden pb-24 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-xl px-4 sm:px-6">
            <h1 class="judul-bagian">Masuk ke PWT AI</h1>

            @if ($galat)
                <div class="panel-kaca mt-8 p-6 text-red-200" role="alert">{{ $galat }}</div>
            @else
                <div class="panel-kaca mt-8 space-y-3 p-6">
                    <p class="text-white/75">Extension <strong class="text-white">PWT AI</strong> di editor kode (VS Code / Antigravity) meminta izin memakai akun anggotamu ({{ auth()->user()->nama }}).</p>
                    <p class="text-sm text-white/70">Setelah disetujui, editor menerima kunci AI pribadimu. Kunci ini tidak memberi akses ke data anggota atau panel pengurus.</p>
                    <p class="text-sm text-amber-200">Prompt dan kode yang kamu kirim lewat PWT AI diteruskan ke penyedia model pihak ketiga. Jangan kirim kata sandi, kunci API, atau data pribadi.</p>
                    <p class="text-xs text-white/70">Jika kamu tidak sedang masuk dari extension PWT AI, tekan <em>Tolak</em>.</p>
                </div>

                <form method="POST" action="{{ route('oauth.authorize.setuju') }}" class="panel-kaca mt-6 p-6">
                    @csrf
                    @foreach ($param as $kunciParam => $nilaiParam)
                        @if ($nilaiParam !== null)
                            <input type="hidden" name="{{ $kunciParam }}" value="{{ $nilaiParam }}">
                        @endif
                    @endforeach
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" name="keputusan" value="izinkan" class="tombol-utama">Izinkan</button>
                        <button type="submit" name="keputusan" value="tolak" formnovalidate class="tombol-kecil">Tolak</button>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endsection

@extends('layouts.app')

@section('title', 'Sambungkan aplikasi | '.$situs->nama_pendek)
@section('robots', 'noindex, nofollow')

@section('isi')
    <section class="relative isolate overflow-hidden pb-24 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-xl px-4 sm:px-6">
            <h1 class="judul-bagian">Sambungkan aplikasi ke panel</h1>

            @if ($galat)
                <div class="panel-kaca mt-8 p-6 text-red-200" role="alert">{{ $galat }}</div>
            @else
                <div class="panel-kaca mt-8 space-y-3 p-6">
                    <p class="text-white/75"><strong class="text-white">{{ $klien->nama }}</strong> meminta akses ke panel pengurus atas namamu ({{ auth()->user()->nama }}).</p>
                    <p class="text-sm text-white/70">Setelah disetujui, kamu dikembalikan ke <strong class="font-mono text-white">{{ $hostRedirect }}</strong>. Jika itu bukan aplikasi yang sedang kamu sambungkan, tekan <em>Tolak</em>.</p>
                    <p class="text-xs text-white/70">Nama aplikasi ditulis oleh aplikasinya sendiri. Yang pasti benar adalah alamat tujuan di atas.</p>
                </div>

                <form method="POST" action="{{ route('oauth.authorize.setuju') }}" class="panel-kaca mt-6 space-y-5 p-6">
                    @csrf
                    @foreach ($param as $kunciParam => $nilaiParam)
                        @if ($nilaiParam !== null)
                            <input type="hidden" name="{{ $kunciParam }}" value="{{ $nilaiParam }}">
                        @endif
                    @endforeach
                    <fieldset>
                        <legend class="label">Izin yang diberikan</legend>
                        <p class="bantuan mb-2">Hanya yang dicentang, dan tetap dibatasi peranmu. Bisa dicabut kapan saja di Panel › Token API & MCP.</p>
                        @foreach ($izin as $kunciIzin => $infoIzin)
                            <label class="pilihan"><input type="checkbox" name="izin[]" value="{{ $kunciIzin }}" @checked(in_array($kunciIzin, old('izin', ['baca']), true))><span>{{ $infoIzin['label'] }}<span class="block text-xs text-white/70">{{ $infoIzin['keterangan'] }}</span></span></label>
                        @endforeach
                        @error('izin')<p class="galat">{{ $message }}</p>@enderror
                    </fieldset>
                    <x-pilih nama="masa" label="Sambungan berlaku" :pilihan="[30 => '30 hari', 90 => '90 hari']" :nilai="old('masa', 30)" />
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" name="keputusan" value="izinkan" class="tombol-utama">Izinkan</button>
                        <button type="submit" name="keputusan" value="tolak" formnovalidate class="tombol-kecil">Tolak</button>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endsection

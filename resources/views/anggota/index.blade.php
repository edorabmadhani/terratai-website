@extends('layouts.app')

@section('title', 'Direktori Anggota | '.$situs->nama_pendek)
@section('deskripsi', 'Kenalan dengan anggota '.$situs->nama_komunitas.': pegiat AI dari berbagai daerah di Indonesia, lengkap dengan minat dan level masing-masing.')
@section('canonical', route('anggota.index'))
@if ($minat || $level || $kota || $daftar->currentPage() > 1)
    @section('robots', 'noindex, follow')
@endif

@section('isi')
    <section class="relative isolate overflow-hidden pb-10 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <p class="label-mono">Anggota</p>
            <h1 class="judul-bagian mt-3">Kenalan dengan anggota</h1>
            <p class="mt-5 max-w-2xl leading-relaxed text-white/70">Anggota komunitas yang profilnya tampil. Cari teman belajar dengan minat yang sama.</p>
            <form method="GET" action="{{ route('anggota.index') }}" class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-4">
                <label class="sr-only" for="saring-minat">Minat</label>
                <select id="saring-minat" name="minat" class="input">
                    <option value="">Semua minat</option>
                    @foreach (\App\Support\Minat::semua() as $slugKat => $kat)
                        <option value="{{ $slugKat }}" @selected($minat === $slugKat)>{{ $kat['label'] }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="saring-level">Level</label>
                <select id="saring-level" name="level" class="input">
                    <option value="">Semua level</option>
                    @foreach (\App\Support\Minat::LEVEL as $nilaiLevel => $labelLevel)
                        <option value="{{ $nilaiLevel }}" @selected($level === $nilaiLevel)>{{ $labelLevel }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="saring-kota">Kabupaten/kota</label>
                <select id="saring-kota" name="kota" class="input">
                    <option value="">Semua kabupaten/kota</option>
                    @foreach ($pilihanKota as $kodeKota => $namaKota)
                        <option value="{{ $kodeKota }}" @selected($kota === $kodeKota)>{{ $namaKota }}</option>
                    @endforeach
                </select>
                <button type="submit" class="tombol-utama">Saring</button>
            </form>
        </div>
    </section>
    <section class="pb-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mb-6 flex flex-col gap-3 rounded-2xl border border-white/[0.06] bg-white/[0.02] p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                <p class="text-white/70">
                    <strong>{{ $jumlahTampil }}</strong> anggota tampil di sini.
                    @if ($jumlahLain > 0)<strong>{{ $jumlahLain }}</strong> anggota lain belum menampilkan profilnya.@endif
                    @if ($minat || $level || $kota)<span class="text-white/70">Hasil saringan: {{ $daftar->total() }}.</span>@endif
                </p>
                @auth
                    @if ($sayaTersembunyi)
                        <form method="POST" action="{{ route('saya.direktori') }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="tombol-utama shrink-0">Tampilkan profil saya</button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('gabung') }}" class="tombol-kecil shrink-0">Gabung &amp; tampilkan profilmu</a>
                @endauth
            </div>
            @if ($daftar->isEmpty())
                <div class="panel-kaca p-10 text-center text-white/70">Belum ada anggota yang cocok dengan saringan ini.</div>
            @else
                <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($daftar as $orang)
                        <li>
                            <a href="{{ route('anggota.show', $orang->username) }}" class="panel-kaca panel-kaca-hover flex h-full flex-col p-5">
                                <div class="flex items-center gap-3">
                                    @include('partials.avatar', ['orang' => $orang, 'ukuran' => 'size-12 text-lg', 'px' => 48])
                                    <div class="min-w-0">
                                        <p class="truncate text-white">{{ $orang->nama }}</p>
                                        <p class="truncate text-xs text-white/70">{{ $orang->profesi }} · {{ $orang->wilayahPublik() }}</p>
                                    </div>
                                </div>
                                <ul class="mt-4 flex flex-wrap gap-1.5">
                                    @foreach ($orang->minat->take(4) as $m)
                                        <li class="status {{ $m->prioritas ? 'status--biru' : '' }}">{{ \App\Support\Minat::semua()[$m->kategori]['singkat'] }} · {{ \App\Support\Minat::LEVEL[$m->level] }}</li>
                                    @endforeach
                                </ul>
                            </a>
                        </li>
                    @endforeach
                </ul>
                {{ $daftar->links() }}
            @endif
        </div>
    </section>
@endsection

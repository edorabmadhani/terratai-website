@extends('layouts.app')

@section('title', 'Masuk | '.$situs->nama_pendek)
@section('deskripsi', 'Masuk ke '.$situs->nama_komunitas.' dengan akun Google untuk mendaftar acara dan mengelola profil anggota.')
@section('robots', 'noindex, follow')

@section('isi')
    <section class="relative isolate flex min-h-[90svh] items-center overflow-hidden px-4 pb-20 pt-32">
        <div class="panel-kaca mx-auto w-full max-w-md p-8 text-center sm:p-10">
            <span class="mx-auto grid size-14 place-items-center rounded-xl bg-biru-malam text-putih">@include('partials.teratai', ['kelas' => 'size-9'])</span>
            <h1 class="mt-6 text-3xl">Masuk ke komunitas</h1>
            <p class="mt-3 text-sm leading-relaxed text-white/70">Pakai akun Google. Anggota baru langsung diarahkan mengisi profil minat (sekitar 3 menit).</p>

            <div class="mt-6 text-left">@include('partials.flash')</div>

            @if ($googleSiap)
                <a href="{{ route('masuk.google') }}" class="tombol-beam mt-2 w-full">
                    <span>
                        <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true"><path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.6 3.9-5.5 3.9-3.3 0-6-2.7-6-6.1s2.7-6.1 6-6.1c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.3 14.6 2.3 12 2.3 6.6 2.3 2.3 6.6 2.3 12s4.3 9.7 9.7 9.7c5.6 0 9.3-3.9 9.3-9.5 0-.6-.1-1.1-.2-1.6z"/></svg>
                        Masuk dengan Google
                    </span>
                </a>
            @else
                <span class="tombol-kedua tombol-mati mt-2 w-full" aria-disabled="true">Masuk dengan Google</span>
                <p class="mt-3 text-xs text-white/70">Login Google belum diaktifkan pengelola situs.</p>
            @endif

            <p class="mt-8 text-xs leading-relaxed text-white/70">Dengan masuk, kamu menyetujui <a href="{{ route('privasi') }}" class="tautan">kebijakan privasi</a>. Nomor WhatsApp dan usia tidak pernah ditampilkan publik.</p>
        </div>
    </section>
@endsection

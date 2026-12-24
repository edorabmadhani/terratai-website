<!DOCTYPE html>
<html lang="id" @if ($tema = \App\Support\Tema::pilihan()) data-tema="{{ $tema }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Panel pengurus') | {{ $situs->nama_pendek }}</title>
    @include('partials.meta-tema')
    @include('partials.kepala-umum')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-clip">
    <a href="#isi" class="lewati">Lewati ke isi</a>
    <div class="lg:grid lg:grid-cols-[15rem_1fr]">
        <aside class="border-b border-white/[0.06] bg-latar-2/60 lg:sticky lg:top-0 lg:h-screen lg:border-b-0 lg:border-r">
            <div class="flex items-center justify-between gap-3 px-4 py-4 lg:block lg:px-5 lg:py-6">
                @include('partials.logo')
                <details class="menu-hp lg:hidden" data-menu-hp>
                    <summary class="grid size-10 cursor-pointer place-items-center rounded-full border border-white/10 bg-white/5 text-white" aria-label="Menu pengurus"><x-ikon nama="menu" class="size-5" /></summary>
                    <nav class="menu-admin absolute inset-x-4 z-50 mt-3 rounded-2xl border border-white/10 bg-latar-2 p-2 shadow-2xl" aria-label="Menu pengurus">
                        @include('admin.menu')
                    </nav>
                </details>
            </div>
            <nav class="menu-admin hidden px-3 lg:block" aria-label="Menu pengurus">
                @include('admin.menu')
            </nav>
        </aside>
        <div class="min-w-0">
            <header class="flex items-center justify-between gap-3 border-b border-white/[0.06] px-4 py-3 sm:px-8">
                <p class="tabular-nums text-xs text-white/70">Panel pengurus · {{ auth()->user()->peranLabel() }}</p>
                <div class="flex items-center gap-3 text-sm">
                    <a href="{{ route('saya.dasbor') }}" class="inline-flex min-h-11 items-center text-white/70 hover:text-white">Dasbor saya</a>
                    <a href="{{ route('beranda') }}" class="inline-flex min-h-11 items-center text-white/70 hover:text-white">Lihat situs</a>
                    @include('partials.ganti-tema')
                </div>
            </header>
            <main id="isi" class="px-4 py-8 sm:px-8">
                @if ($situs->disembunyikan())
                    <div class="pesan pesan--info mb-6"><x-ikon nama="eye" class="size-5" /><p>Situs masih <strong>disembunyikan dari Google</strong> (mode uji coba). Matikan di Pengaturan saat peluncuran.</p></div>
                @endif
                @include('partials.flash')
                @yield('isi')
            </main>
        </div>
    </div>
</body>
</html>

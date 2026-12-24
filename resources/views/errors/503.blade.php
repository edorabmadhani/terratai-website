<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sedang perawatan</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    {{-- Sengaja tanpa database, sesi, atau layout utama: halaman ini harus tetap tampil saat sistem bermasalah --}}
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen">
    <main class="flex min-h-screen items-center justify-center px-4 text-center">
        <div class="max-w-lg">
            <p class="font-mono text-sm text-merek">503</p>
            <h1 class="judul-bagian mt-4">Sedang perawatan</h1>
            <p class="mt-4 text-white/70">Situs sedang diperbarui. Coba lagi beberapa menit lagi.</p>
            <a href="/" class="tombol-kedua mt-8">Ke beranda</a>
        </div>
    </main>
</body>
</html>

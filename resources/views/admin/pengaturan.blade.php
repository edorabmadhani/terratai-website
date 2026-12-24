@extends('layouts.admin')

@section('title', 'Pengaturan')

@section('isi')
    <h1 class="text-3xl">Pengaturan situs</h1>
    <section class="panel-kaca mt-6 p-6" aria-labelledby="judul-seo-ringkas">
        <h2 id="judul-seo-ringkas" class="text-lg">SEO & GEO</h2>
        <p class="mt-1 text-sm text-white/70">Berkas berikut dibuat otomatis dari isi situs. Daftarkan sitemap di <a href="https://search.google.com/search-console" class="tautan" rel="noopener" target="_blank">Google Search Console</a> dan <a href="https://www.bing.com/webmasters" class="tautan" rel="noopener" target="_blank">Bing Webmaster</a> setelah saklar "sembunyikan dari Google" dimatikan.</p>
        <ul class="mt-4 grid grid-cols-1 gap-2 text-sm sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([['sitemap.xml', route('sitemap'), 'Daftar semua halaman untuk mesin pencari'], ['robots.txt', route('robots'), 'Aturan crawler, termasuk crawler AI'], ['llms.txt', route('llms'), 'Ringkasan situs untuk asisten AI (GEO)'], ['RSS blog', route('blog.feed'), 'Umpan tulisan terbaru']] as [$namaB, $urlB, $ketB])
                <li class="rounded-xl border border-white/[0.06] bg-white/[0.02] p-3"><a href="{{ $urlB }}" class="font-mono text-merek hover:text-white" target="_blank">{{ $namaB }}</a><span class="block text-xs text-white/70">{{ $ketB }}</span></li>
            @endforeach
        </ul>
        <p class="mt-3 text-xs {{ $situs->disembunyikan() ? 'text-amber-200' : 'text-emerald-300' }}">Status: {{ $situs->disembunyikan() ? 'situs DISEMBUNYIKAN dari mesin pencari & AI (sitemap kosong, robots menolak semua).' : 'situs terbuka untuk mesin pencari.' }}</p>
    </section>
    <form method="POST" action="{{ route('admin.pengaturan.update') }}" enctype="multipart/form-data" class="mt-8 space-y-6">
        @csrf @method('PUT')
        @foreach ($kelompok as $kodeKelompok => $kelompokItem)
            <fieldset class="panel-kaca p-6">
                <legend class="sr-only">{{ $kelompokItem['judul'] }}</legend>
                <h2 class="text-xl">{{ $kelompokItem['judul'] }}</h2>
                <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                    @foreach ($kelompokItem['bidang'] as $kunciB => $b)
                        @if ($b['tipe'] === 'saklar')
                            <div class="md:col-span-2">
                                <input type="hidden" name="{{ $kunciB }}" value="0">
                                <label class="pilihan"><input type="checkbox" name="{{ $kunciB }}" value="1" @checked(old($kunciB, $situs->ambil($kunciB)) === '1')><span>{{ $b['label'] }}@if (isset($b['bantuan']))<span class="block text-xs text-white/70">{{ $b['bantuan'] }}</span>@endif</span></label>
                            </div>
                        @elseif ($b['tipe'] === 'gambar')
                            <div>
                                @if ($situs->ambil($kunciB))
                                    <img src="{{ $situs->ambil($kunciB) }}" alt="{{ $b['label'] }}" width="160" height="160" @class(['mb-3 h-28 w-auto rounded-lg p-2', 'bg-putih' => in_array($kunciB, ['qris_gambar', 'tanda_tangan_gambar'], true), 'bg-white/10' => ! in_array($kunciB, ['qris_gambar', 'tanda_tangan_gambar'], true)])>
                                    <label class="mb-3 flex items-center gap-2 text-xs text-white/70"><input type="checkbox" name="hapus_{{ $kunciB }}" value="1">Hapus gambar ini</label>
                                @endif
                                <x-bidang :nama="$kunciB" :label="$b['label']" tipe="file" accept="image/jpeg,image/png,image/webp" :bantuan="$b['bantuan'] ?? null" />
                            </div>
                        @else
                            <x-bidang :class="$b['tipe'] === 'textarea' ? 'md:col-span-2' : ''" :nama="$kunciB" :label="$b['label']" :tipe="$b['tipe'] === 'angka' ? 'number' : ($b['tipe'] === 'url' ? 'url' : $b['tipe'])" :nilai="$situs->ambil($kunciB)" :bantuan="$b['bantuan'] ?? null" :wajib="empty($b['kosong_ok'])" rows="3" />
                        @endif
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <div class="sticky bottom-4 flex justify-end">
            <button type="submit" class="tombol-utama shadow-2xl">Simpan pengaturan</button>
        </div>
    </form>
@endsection

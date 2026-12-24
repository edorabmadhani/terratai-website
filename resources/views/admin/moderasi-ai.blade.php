@extends('layouts.admin')

@section('title', 'Moderasi AI')

@section('isi')
    <h1 class="text-3xl">Moderasi AI</h1>
    <p class="mt-2 max-w-3xl text-sm text-white/70">
        Karya dan tulisan anggota diperiksa otomatis saat dikirim: kata terlarang, setiap tautan sampai tujuan akhirnya, Google Safe Browsing, lalu AI.
        Tautan toko/marketplace/kontak penjual dan kiriman pertama anggota selalu ditinjau pengurus.
    </p>

    <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="panel-kaca p-6">
            <h2 class="text-xl">Mode</h2>
            <form method="POST" action="{{ route('admin.moderasi.mode') }}" class="mt-4 space-y-2">
                @csrf @method('PUT')
                @foreach (\App\Services\Moderasi\KunciModerasi::MODE as $nilaiMode => $labelMode)
                    <label class="pilihan"><input type="radio" name="mode" value="{{ $nilaiMode }}" @checked($mode === $nilaiMode)>{{ $labelMode }}</label>
                @endforeach
                <button type="submit" class="tombol-utama mt-2">Simpan mode</button>
            </form>
            @if ($mode === 'otomatis' && (! $kunciAi || ! $kunciSb))
                <p class="mt-3 text-xs text-amber-200">Kunci belum lengkap: tanpa kunci AI dan Safe Browsing tidak ada kiriman yang lolos otomatis (semua ditahan untuk pengurus).</p>
            @endif
        </section>

        <section class="panel-kaca p-6">
            <h2 class="text-xl">Ringkasan 7 hari</h2>
            <ul class="mt-4 grid grid-cols-3 gap-3">
                <li class="tile-metrik"><p class="angka-metrik">{{ $rekap['lolos'] ?? 0 }}</p><p class="mt-2 text-xs text-white/70">Aman</p></li>
                <li class="tile-metrik"><p class="angka-metrik">{{ $rekap['tahan'] ?? 0 }}</p><p class="mt-2 text-xs text-white/70">Perlu ditinjau</p></li>
                <li class="tile-metrik"><p class="angka-metrik">{{ $rekap['tolak'] ?? 0 }}</p><p class="mt-2 text-xs text-white/70">Berbahaya</p></li>
            </ul>
            <p class="mt-3 text-xs text-white/70">Sisa jatah pemeriksaan AI hari ini: {{ $sisaKuota }} dari {{ config('moderasi.batas_harian') }}.</p>
        </section>
    </div>

    <section class="panel-kaca mt-6 p-6">
        <h2 class="text-xl">Kunci API</h2>
        <dl class="mt-4 grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
            <div><dt class="text-white/70">AI (Anthropic, model {{ config('moderasi.model') }})</dt><dd class="text-white">{{ $kunciAi ? 'Terpasang ('.$kunciAi.')' : 'Belum dipasang' }}</dd></div>
            <div><dt class="text-white/70">Google Safe Browsing</dt><dd class="text-white">{{ $kunciSb ? 'Terpasang ('.$kunciSb.')' : 'Belum dipasang' }}</dd></div>
        </dl>
        @can('kelola-kunci-ai')
            <form method="POST" action="{{ route('admin.moderasi.kunci') }}" class="mt-6 max-w-xl space-y-4" autocomplete="off">
                @csrf @method('PUT')
                {{-- Input biasa tanpa value: kunci tidak pernah dikirim balik ke peramban (juga tidak di-flash, lihat dontFlash) --}}
                <div>
                    <label for="kunci_anthropic" class="label">Kunci API Anthropic baru (opsional)</label>
                    <input id="kunci_anthropic" name="kunci_anthropic" type="password" class="input mt-2" placeholder="sk-ant-…" autocomplete="new-password" spellcheck="false">
                    <p class="mt-1 text-xs text-white/70">Kosongkan bila tidak diganti. Disimpan terenkripsi, tidak pernah ditampilkan lagi.</p>
                    @error('kunci_anthropic')<p class="galat">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="kunci_safebrowsing" class="label">Kunci API Google Safe Browsing baru (opsional)</label>
                    <input id="kunci_safebrowsing" name="kunci_safebrowsing" type="password" class="input mt-2" autocomplete="new-password" spellcheck="false">
                    <p class="mt-1 text-xs text-white/70">Dari Google Cloud Console (project yang sama dengan login Google), aktifkan "Safe Browsing API".</p>
                    @error('kunci_safebrowsing')<p class="galat">{{ $message }}</p>@enderror
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="tombol-utama">Simpan kunci</button>
                    @if ($kunciAi)<button type="submit" name="hapus" value="{{ \App\Services\Moderasi\KunciModerasi::ANTHROPIC }}" class="tombol-kecil" data-konfirmasi="Hapus kunci AI?">Hapus kunci AI</button>@endif
                    @if ($kunciSb)<button type="submit" name="hapus" value="{{ \App\Services\Moderasi\KunciModerasi::SAFE_BROWSING }}" class="tombol-kecil">Hapus kunci Safe Browsing</button>@endif
                </div>
            </form>
        @else
            <p class="mt-4 text-xs text-white/70">Kunci API hanya bisa dipasang atau diganti oleh pemilik akun API.</p>
        @endcan
    </section>

    <section class="mt-10">
        <h2 class="text-xl">Pemeriksaan terakhir</h2>
        <div class="panel-kaca mt-4 overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Waktu</th><th>Kiriman</th><th>Hasil</th><th>Alasan</th></tr></thead>
                <tbody>
                    @forelse ($riwayat as $r)
                        <tr>
                            <td class="whitespace-nowrap text-xs text-white/70">{{ $r->created_at->translatedFormat('j M H.i') }}</td>
                            <td class="whitespace-nowrap text-xs">
                                <a href="{{ $r->subjek_tipe === 'karya' ? route('admin.karya.edit', $r->subjek_id) : route('admin.blog.edit', $r->subjek_id) }}" class="tautan">{{ $r->subjek_tipe === 'karya' ? 'Karya' : 'Tulisan' }} #{{ $r->subjek_id }}</a>
                                <span class="block text-white/70">mode {{ $r->mode }}</span>
                            </td>
                            <td><span @class(['status', 'status--hijau' => $r->hasil === 'lolos', 'status--kuning' => $r->hasil === 'tahan', 'status--merah' => $r->hasil === 'tolak'])>{{ ['lolos' => 'Aman', 'tahan' => 'Ditinjau', 'tolak' => 'Berbahaya'][$r->hasil] ?? $r->hasil }}</span></td>
                            <td class="max-w-xl text-xs text-white/70">{{ $r->ringkasan }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-white/70">Belum ada pemeriksaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

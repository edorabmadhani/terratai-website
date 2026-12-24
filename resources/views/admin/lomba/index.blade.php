@extends('layouts.admin')

@section('title', 'Lomba')

@section('isi')
    <h1 class="text-3xl">Lomba</h1>
    @if (! $lomba)
        <p class="mt-4 text-white/70">Belum ada lomba. Aktifkan dari server: <code class="tabular-nums">php artisan lomba:siapkan &lt;id-acara&gt;</code>.</p>
    @else
        @php
            $tenggatWib = $lomba->tenggat_at->timezone('Asia/Jakarta');
            $teksKriteria = collect($lomba->kriteria ?? [])->map(fn ($k) => $k['nama'].' | '.$k['bobot'].' | '.$k['maks'].' | '.($k['fokus'] ?? ''))->implode("\n");
            $juriPerId = $juri->keyBy('id');
            $adaFinalis = $rekap->contains(fn ($b) => $b['kiriman']->finalis_at);
            [$nilaiMasuk, $nilaiPerlu] = app(\App\Services\LayananLomba::class)->progresPenilaian($lomba);
            $nilaiTampil = $nilaiPerlu > 0 && $nilaiMasuk >= $nilaiPerlu;
        @endphp
        <p class="mt-2 text-sm text-white/70">
            {{ $lomba->judul }} · tenggat {{ $tenggatWib->translatedFormat('j M Y H.i') }} WIB ·
            <a href="{{ route('lomba.show', $lomba) }}" class="tautan" target="_blank">halaman publik</a>
        </p>
        <p class="mt-2 text-sm text-amber-200">Halaman ini menampilkan nama pembuat karya. Jangan diperlihatkan ke juri agar penilaian tetap anonim.</p>

        <div class="mt-6 flex flex-wrap gap-2">
            <span class="status">{{ $rekap->count() }} kiriman lengkap</span>
            <span class="status">{{ $belumLengkap->count() }} belum lengkap</span>
            <span @class(['status', 'status--hijau' => $lomba->juriDibuka()])>{{ $lomba->juriDibuka() ? 'Penilaian juri dibuka' : 'Penilaian juri belum dibuka' }}</span>
            @if ($lomba->kurasi_dikunci_at)<span class="status status--kuning">Kurasi dikunci</span>@endif
            @if ($lomba->diumumkan())<span class="status status--biru">Sudah diumumkan</span>@endif
        </div>

        {{-- Rekap + finalis + juara --}}
        <section class="panel-kaca mt-6 overflow-x-auto p-6">
            <h2 class="text-xl">Rekap nilai</h2>
            <p class="mt-1 text-sm text-white/70">Nilai tiap juri 10–100: Σ(skor ÷ maks × bobot). Nilai karya = rata-rata semua juri. Urut dari tertinggi. Nilai sama diputus rata-rata Filosofi, lalu Estetika (dua kriteria pertama rubrik); bila masih sama ditandai "seri" dan diputuskan musyawarah juri.</p>
            <p @class(['mt-2 text-sm', 'text-amber-200' => ! $nilaiTampil, 'text-emerald-300' => $nilaiTampil])>
                {{ $nilaiMasuk }} dari {{ $nilaiPerlu }} penilaian masuk.
                {{ $nilaiTampil ? 'Semua juri sudah menilai semua karya.' : 'Nilai dan peringkat tampil setelah semua juri menilai semua karya.' }}
            </p>
            @if ($rekap->isEmpty())
                <p class="mt-4 text-white/70">Belum ada kiriman lengkap.</p>
            @else
                <form method="POST" action="{{ route('admin.lomba.finalis', $lomba) }}" id="form-finalis">@csrf @method('PUT')</form>
                <form method="POST" action="{{ route('admin.lomba.juara', $lomba) }}" id="form-juara">@csrf @method('PUT')</form>
                <table class="mt-4 w-full min-w-[40rem] text-left text-sm" data-galeri>
                    <thead class="text-white/70">
                        <tr>
                            <th class="py-2 pr-3">Kode</th><th class="py-2 pr-3">Peserta</th>
                            @foreach ($juri as $juriKolom)<th class="py-2 pr-3" title="{{ $juriKolom->email }}">{{ $juriKolom->user?->nama ?? $juriKolom->email }}</th>@endforeach
                            <th class="py-2 pr-3">Rata-rata</th><th class="py-2 pr-3">Finalis</th><th class="py-2">Juara</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rekap as $barisRekap)
                            @php $kirimanRekap = $barisRekap['kiriman']; @endphp
                            <tr class="border-t border-white/10 align-top">
                                <td class="py-2 pr-3 tabular-nums">{{ $kirimanRekap->nomor ? $kirimanRekap->kode() : '–' }}</td>
                                <td class="py-2 pr-3">
                                    {{ $kirimanRekap->user->nama }}
                                    @if ($kirimanRekap->berkas->whereNotNull('pratinjau')->isNotEmpty())
                                        {{-- Pratinjau WebP dibuka di lightbox (bukan unduhan, tidak diaudit); berkas asli tetap lewat tautan unduh di bawah --}}
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            @foreach ($kirimanRekap->berkas->whereNotNull('pratinjau') as $berkasPratinjau)
                                                @php $labelBerkas = \App\Models\BerkasKiriman::JENIS[$berkasPratinjau->jenis]; @endphp
                                                <a href="{{ route('lomba.berkas.lihat', [$lomba, $berkasPratinjau, 'pratinjau' => 1]) }}" data-foto="{{ $kirimanRekap->user->nama }} · {{ $labelBerkas }}"
                                                    class="block rounded-lg border border-white/10 bg-white/5 p-1 transition hover:border-merek/50" target="_blank" rel="noopener">
                                                    <img src="{{ route('lomba.berkas.lihat', [$lomba, $berkasPratinjau, 'pratinjau' => 1]) }}" alt="{{ $labelBerkas }} {{ $kirimanRekap->user->nama }}"
                                                        class="size-16 object-contain" loading="lazy">
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                    <details class="mt-1 text-xs text-white/70">
                                        <summary class="cursor-pointer">Berkas &amp; filosofi</summary>
                                        <ul class="mt-1 space-y-0.5">
                                            @foreach ($kirimanRekap->berkas as $berkasRekap)
                                                <li>
                                                    <a href="{{ route('admin.lomba.berkas', [$lomba, $berkasRekap]) }}" class="tautan">{{ \App\Models\BerkasKiriman::JENIS[$berkasRekap->jenis] }}: {{ $berkasRekap->nama_asli }}</a>
                                                    @if ($berkasRekap->ekstensi() === 'pdf')
                                                        · <a href="{{ route('lomba.berkas.lihat', [$lomba, $berkasRekap, 'baca' => 1]) }}" class="tautan" target="_blank" rel="noopener" data-buka-pdf="{{ $kirimanRekap->user->nama }} · {{ $berkasRekap->nama_asli }}">Buka PDF</a>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                        <p class="mt-1 whitespace-pre-line">{{ $kirimanRekap->filosofi }}</p>
                                    </details>
                                </td>
                                @foreach ($juri as $juriKolom)
                                    <td class="py-2 pr-3 tabular-nums">
                                        @if (! isset($barisRekap['nilai'][$juriKolom->id]))
                                            –
                                        @else
                                            {{ $nilaiTampil ? number_format($barisRekap['nilai'][$juriKolom->id], 1, ',', '') : '✓' }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="py-2 pr-3 tabular-nums">
                                    @if ($nilaiTampil)
                                        {{ number_format($barisRekap['rata'], 1, ',', '') }}
                                        @if ($barisRekap['seri'])<span class="status status--kuning ml-1">seri</span>@endif
                                    @else
                                        <span class="text-white/70">{{ $barisRekap['jumlah_juri'] }}/{{ $juri->count() }} juri</span>
                                    @endif
                                </td>
                                <td class="py-2 pr-3"><input type="checkbox" name="kiriman[]" value="{{ $kirimanRekap->id }}" form="form-finalis" @checked($kirimanRekap->finalis_at) aria-label="Finalis {{ $kirimanRekap->user->nama }}"></td>
                                <td class="py-2">
                                    @if ($kirimanRekap->finalis_at)
                                        <select name="juara[{{ $kirimanRekap->id }}]" form="form-juara" class="input w-24 py-1" aria-label="Juara {{ $kirimanRekap->user->nama }}">
                                            <option value="">–</option>
                                            @foreach ([1, 2, 3] as $peringkat)<option value="{{ $peringkat }}" @selected($kirimanRekap->juara === $peringkat)>{{ $peringkat }}</option>@endforeach
                                        </select>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @include('partials.lightbox', ['labelLightbox' => 'Pratinjau karya'])
                @include('partials.penampil-pdf')
                <div class="mt-4 flex flex-wrap gap-3">
                    @if ($nilaiTampil)
                        <button type="submit" form="form-finalis" class="tombol-kecil">Simpan finalis</button>
                    @endif
                    @if ($adaFinalis)
                        <button type="submit" form="form-juara" class="tombol-kecil">Simpan juara</button>
                        @if (! $lomba->voting)
                            <form method="POST" action="{{ route('admin.lomba.voting', $lomba) }}">@csrf<button type="submit" class="tombol-kecil">Buat voting dari finalis</button></form>
                        @else
                            <a href="{{ route('admin.voting.edit', $lomba->voting) }}" class="tombol-kecil">Buka voting finalis ({{ $lomba->voting->statusLabel() }})</a>
                        @endif
                    @endif
                    <form method="POST" action="{{ route('admin.lomba.kunci', $lomba) }}">@csrf @method('PATCH')<button type="submit" class="tombol-kecil">{{ $lomba->kurasi_dikunci_at ? 'Buka kunci kurasi' : 'Kunci kurasi' }}</button></form>
                    <form method="POST" action="{{ route('admin.lomba.umumkan', $lomba) }}">@csrf @method('PATCH')<button type="submit" class="{{ $lomba->diumumkan() ? 'tombol-bahaya' : 'tombol-utama' }}">{{ $lomba->diumumkan() ? 'Tarik pengumuman' : 'Umumkan pemenang' }}</button></form>
                </div>
            @endif
        </section>

        @if ($belumLengkap->isNotEmpty())
            <section class="panel-kaca mt-4 p-6">
                <h2 class="text-xl">Belum lengkap</h2>
                <p class="mt-1 text-sm text-white/70">Tidak ikut dinilai juri kecuali dilengkapi sebelum tenggat.</p>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($belumLengkap as $kirimanKurang)
                        <li>{{ $kirimanKurang->user->nama }} <span class="text-white/70">· {{ implode(', ', app(\App\Services\LayananLomba::class)->kekurangan($kirimanKurang)) }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-2">
            <section class="panel-kaca p-6">
                <h2 class="text-xl">Dewan juri</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse ($juri as $juriItem)
                        <li class="flex items-center justify-between gap-3">
                            <span>{{ $juriItem->user?->nama ?? 'Belum pernah login' }} <span class="text-white/70">· {{ $juriItem->email }} · {{ $juriItem->nilai_count }} karya dinilai</span></span>
                            <form method="POST" action="{{ route('admin.lomba.juri.hapus', [$lomba, $juriItem]) }}">@csrf @method('DELETE')<button type="submit" class="tombol-kecil" aria-label="Hapus juri {{ $juriItem->email }}"><x-ikon nama="trash-2" class="size-4" /></button></form>
                        </li>
                    @empty
                        <li class="text-white/70">Belum ada juri.</li>
                    @endforelse
                </ul>
                <form method="POST" action="{{ route('admin.lomba.juri.simpan', $lomba) }}" class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf
                    <x-bidang nama="email" label="Email Google juri" tipe="email" class="min-w-64 flex-1" required />
                    <button type="submit" class="tombol-kecil">Tambah juri</button>
                </form>
            </section>

            <section class="panel-kaca p-6">
                <h2 class="text-xl">Rubrik penilaian</h2>
                <form method="POST" action="{{ route('admin.lomba.kriteria', $lomba) }}" class="mt-3 space-y-3">
                    @csrf @method('PUT')
                    <x-bidang nama="kriteria" label="Satu baris per kriteria: Nama | bobot | skor maks | fokus" tipe="textarea" rows="6" :nilai="$teksKriteria"
                        bantuan="Jumlah bobot harus 100. Rubrik terkunci setelah ada nilai juri." />
                    <button type="submit" class="tombol-kecil">Simpan rubrik</button>
                </form>
            </section>
        </div>
    @endif
@endsection

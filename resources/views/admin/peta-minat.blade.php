@extends('layouts.admin')

@section('title', 'Peta minat')

@section('isi')
    @php
        $s = $peta->saringan;
        $aktif = $peta->aktif();
        $kategoriPilih = $s['kategori'];
        $tautan = fn (array $ubah) => route('admin.peta-minat', array_filter(array_merge($aktif, $ubah), fn ($v) => $v !== null));
        $maksDari = fn (array $angka) => max([1, ...array_values($angka)]);
    @endphp

    <h1 class="text-3xl">Peta minat</h1>
    <p class="mt-2 max-w-3xl text-sm text-white/70">Untuk merancang kelas per level: klik angka di matriks untuk melihat siapa peminatnya, jadwal yang cocok, wilayah, dan calon pemateri. Halaman ini sengaja tanpa kontak (WA/email).</p>

    {{-- Saringan --}}
    <form method="GET" class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <label class="sr-only" for="pm-kategori">Kategori</label>
        <select id="pm-kategori" name="kategori" class="input">
            <option value="">Semua kategori</option>
            @foreach (\App\Support\Minat::semua() as $slugK => $kat)<option value="{{ $slugK }}" @selected($kategoriPilih === $slugK)>{{ $kat['singkat'] }}</option>@endforeach
        </select>
        <label class="sr-only" for="pm-level">Level</label>
        <select id="pm-level" name="level" class="input">
            <option value="">Semua level</option>
            @foreach (\App\Support\Minat::LEVEL as $nilaiL => $labelL)<option value="{{ $nilaiL }}" @selected($s['level'] === $nilaiL)>{{ $labelL }}</option>@endforeach
        </select>
        <label class="sr-only" for="pm-usia">Usia</label>
        <select id="pm-usia" name="usia" class="input">
            <option value="">Semua usia</option>
            @foreach (\App\Support\Survei::USIA as $rentangU)<option value="{{ $rentangU }}" @selected($s['usia'] === $rentangU)>{{ $rentangU }}</option>@endforeach
        </select>
        <label class="sr-only" for="pm-wilayah">Wilayah</label>
        <select id="pm-wilayah" name="wilayah" class="input">
            <option value="">Semua wilayah</option>
            <optgroup label="Kabupaten/kota">
                @foreach ($pilihanKabupaten as $kodeW => $namaW)<option value="{{ $kodeW }}" @selected($s['wilayah'] === $kodeW)>{{ $namaW }}</option>@endforeach
            </optgroup>
            <optgroup label="Kecamatan di Banyumas">
                @foreach ($pilihanKecamatan as $kodeW => $namaW)<option value="{{ $kodeW }}" @selected($s['wilayah'] === $kodeW)>{{ $namaW }}</option>@endforeach
            </optgroup>
        </select>
        <label class="sr-only" for="pm-profesi">Profesi</label>
        <select id="pm-profesi" name="profesi" class="input">
            <option value="">Semua profesi</option>
            @foreach (\App\Support\Survei::PROFESI as $namaProf)<option value="{{ $namaProf }}" @selected($s['profesi'] === $namaProf)>{{ $namaProf }}</option>@endforeach
        </select>
        <label class="sr-only" for="pm-hari">Hari</label>
        <select id="pm-hari" name="hari" class="input">
            <option value="">Semua hari</option>
            @foreach (\App\Support\Survei::HARI as $namaHari)<option value="{{ $namaHari }}" @selected($s['hari'] === $namaHari)>{{ $namaHari }}</option>@endforeach
        </select>
        <label class="sr-only" for="pm-waktu">Jam</label>
        <select id="pm-waktu" name="waktu" class="input">
            <option value="">Semua jam</option>
            @foreach (\App\Support\Survei::WAKTU as $namaWaktu)<option value="{{ $namaWaktu }}" @selected($s['waktu'] === $namaWaktu)>{{ $namaWaktu }}</option>@endforeach
        </select>
        <label class="sr-only" for="pm-format">Format</label>
        <select id="pm-format" name="format" class="input">
            <option value="">Semua format</option>
            @foreach (\App\Support\Survei::FORMAT as $kunciF => $labelF)<option value="{{ $kunciF }}" @selected($s['format'] === $kunciF)>{{ $labelF }}</option>@endforeach
        </select>
        <label class="flex items-center gap-2 text-sm text-white/75">
            <input type="checkbox" name="prioritas" value="1" @checked($s['prioritas'])> Hanya yang memprioritaskan
        </label>
        <div class="flex items-center gap-3">
            <button type="submit" class="tombol-utama">Terapkan</button>
            @if ($aktif)<a href="{{ route('admin.peta-minat') }}" class="text-sm text-white/70 hover:text-white">Hapus saringan</a>@endif
        </div>
    </form>
    <p class="mt-2 text-xs text-white/70">Level dan "hanya yang memprioritaskan" berlaku setelah kategori dipilih.</p>

    {{-- Gambaran umum (tanpa kategori) --}}
    @if ($gambaran)
        <h2 class="sr-only">Gambaran umum</h2>
        <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach (['Anggota bersurvei' => $gambaran['total'], 'Sudah konfirmasi profil' => $gambaran['terkonfirmasi'], 'Baru 30 hari terakhir' => $gambaran['baru30Hari'], 'Bersedia jadi pemateri' => $gambaran['bersediaPemateri']] as $labelKartu => $angkaKartu)
                <div class="panel-kaca p-5">
                    <p class="label-mono text-white/70">{{ $labelKartu }}</p>
                    <p class="mt-2 tabular-nums text-3xl text-white">{{ $angkaKartu }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
            @foreach (['Usia' => $gambaran['usia'], 'Kabupaten/kota' => $gambaran['kabupaten'], 'Kecamatan di Banyumas' => $gambaran['kecamatanBanyumas']] as $namaKotak => $isiKotak)
                @include('admin.peta-minat.batang', ['namaKotak' => $namaKotak, 'isiKotak' => $isiKotak])
            @endforeach
        </div>

        <section class="panel-kaca mt-6 p-6">
            <h2 class="text-lg">Anggota baru per bulan</h2>
            <p class="mt-1 text-xs text-white/70">Dari tanggal akun dibuat. Akun impor Google Form semuanya tercatat di bulan impor.</p>
            <div class="mt-4 flex h-40 items-end gap-2">
                @php
                    $maksBulan = $maksDari($gambaran['pertumbuhan']);
                @endphp
                @foreach ($gambaran['pertumbuhan'] as $bulanG => $nBulan)
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-1">
                        <span class="tabular-nums text-xs text-white/70">{{ $nBulan }}</span>
                        @if ($nBulan > 0)<div class="w-full rounded-t bg-merek-tua/70 {{ \App\Support\Statistik::kelasTinggi($nBulan, $maksBulan) }}"></div>@endif
                        <span class="text-[10px] text-white/70">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $bulanG)->translatedFormat('M y') }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Matriks kategori × level --}}
    <section class="panel-kaca mt-8 p-6">
        <h2 class="text-xl">Kategori × level</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Kategori</th>@foreach (\App\Support\Minat::LEVEL as $labelL)<th class="text-right">{{ $labelL }}</th>@endforeach<th class="text-right">Prioritas</th></tr></thead>
                <tbody>
                    @foreach ($matriks as $slugK => $selM)
                        <tr @class(['bg-white/[0.04]' => $kategoriPilih === $slugK])>
                            <td class="whitespace-nowrap text-white">{{ \App\Support\Minat::label($slugK) }}</td>
                            @foreach (array_keys(\App\Support\Minat::LEVEL) as $nilaiL)
                                <td class="text-right tabular-nums">
                                    <a href="{{ $tautan(['kategori' => $slugK, 'level' => $nilaiL, 'prioritas' => null]) }}" @class(['hover:text-sky-200', 'text-merek' => $kategoriPilih === $slugK && $s['level'] === $nilaiL])>{{ $selM[$nilaiL] }}</a>
                                </td>
                            @endforeach
                            <td class="text-right tabular-nums">
                                <a href="{{ $tautan(['kategori' => $slugK, 'level' => null, 'prioritas' => '1']) }}" @class(['text-white hover:text-sky-200', 'text-merek' => $kategoriPilih === $slugK && $s['prioritas']])>{{ $selM['prioritas'] }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 max-w-3xl text-xs text-white/70">Survei lama meminta level untuk <em>semua</em> kategori, jadi banyak responden memilih "Pemula" di semuanya. Kolom <strong class="text-white/75">Prioritas</strong> (maksimal 3 per orang) lebih bisa dipercaya sebagai minat sungguhan.</p>
    </section>

    {{-- Rincian kelompok --}}
    @if ($rincian)
        <section class="mt-8">
            <h2 class="text-2xl">{{ \App\Support\Minat::label($kategoriPilih) }}@if ($s['level']) · {{ \App\Support\Minat::LEVEL[$s['level']] }}@endif</h2>
            <p class="mt-1 text-white/75"><span class="tabular-nums text-white">{{ $rincian['jumlah'] }} orang</span> ({{ $rincian['jumlahPrioritas'] }} menjadikannya prioritas)</p>

            <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
                <section class="panel-kaca p-6">
                    <h3 class="text-lg">Jadwal cocok</h3>
                    <p class="mt-1 text-xs text-white/70">Jumlah orang yang memilih hari dan jam itu sekaligus.@if ($rincian['jadwalTerbaik']) Terbanyak: <strong class="text-white/80">{{ $rincian['jadwalTerbaik']['hari'] }}, {{ $rincian['jadwalTerbaik']['waktu'] }}</strong> ({{ $rincian['jadwalTerbaik']['n'] }} orang).@endif</p>
                    <div class="mt-4 overflow-x-auto">
                        <table class="tabel">
                            <thead><tr><th>Hari</th>@foreach (\App\Support\Survei::WAKTU as $namaWaktu)<th class="text-right">{{ \Illuminate\Support\Str::before($namaWaktu, ' (') }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach ($rincian['jadwal'] as $namaHari => $barisJadwal)
                                    <tr>
                                        <td class="whitespace-nowrap">{{ $namaHari }}</td>
                                        @foreach ($barisJadwal as $namaWaktu => $nJadwal)
                                            @php
                                                $terbaik = $rincian['jadwalTerbaik'] && $rincian['jadwalTerbaik']['hari'] === $namaHari && $rincian['jadwalTerbaik']['waktu'] === $namaWaktu;
                                            @endphp
                                            <td @class(['text-right tabular-nums', 'bg-merek/15 text-merek' => $terbaik])>{{ $nJadwal }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="panel-kaca p-6">
                    <h3 class="text-lg">Jenjang di kategori ini</h3>
                    <p class="mt-1 text-xs text-white/70">Semua level di {{ \App\Support\Minat::label($kategoriPilih) }} (sesuai saringan selain level).</p>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach ($rincian['levelLain'] as $nilaiL => $nLevel)
                            <li class="flex justify-between gap-3"><a href="{{ $tautan(['level' => $nilaiL, 'prioritas' => null]) }}" class="text-white/75 hover:text-sky-200">{{ \App\Support\Minat::LEVEL[$nilaiL] }}</a><span class="tabular-nums text-white">{{ $nLevel }}</span></li>
                        @endforeach
                    </ul>
                    <h3 class="mt-6 text-lg">Calon pemateri</h3>
                    <p class="mt-1 text-xs text-white/70">Level lanjut di kategori ini dan bersedia mengisi.</p>
                    <ul class="mt-3 divide-y divide-white/[0.06] text-sm">
                        @forelse ($rincian['pemateri'] as $calonP)
                            <li class="flex flex-col gap-1 py-2 sm:flex-row sm:items-center sm:justify-between">
                                <span class="text-white">{{ $calonP['nama'] }}@if ($calonP['topik'])<span class="block text-xs text-white/70">{{ $calonP['topik'] }}</span>@endif</span>
                                <span class="status {{ $calonP['kesediaan'] === 'ya' ? 'status--hijau' : '' }}">{{ $calonP['kesediaan'] === 'ya' ? 'Bersedia' : 'Mungkin' }}</span>
                            </li>
                        @empty
                            <li class="py-2 text-white/70">Belum ada.</li>
                        @endforelse
                    </ul>
                </section>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2 xl:grid-cols-3">
                @foreach ([
                    'Format' => collect($rincian['format'])->mapWithKeys(fn ($n, $k) => [\App\Support\Survei::FORMAT[$k] => $n])->all(),
                    'Usia' => $rincian['usia'],
                    'Kabupaten/kota' => $rincian['kabupaten'],
                    'Kecamatan di Banyumas' => $rincian['kecamatanBanyumas'],
                    'Profesi' => $rincian['profesi'],
                    'Tools yang sudah dipakai' => $rincian['tools'],
                ] as $namaKotak => $isiKotak)
                    @include('admin.peta-minat.batang', ['namaKotak' => $namaKotak, 'isiKotak' => $isiKotak])
                @endforeach
            </div>
            <p class="mt-2 text-xs text-white/70">Anggota di bawah 18 tahun tidak dihitung di sebaran wilayah dan profesi.</p>
        </section>
    @endif

    {{-- Daftar anggota --}}
    <section class="mt-8">
        <h2 class="text-xl">Daftar anggota <span class="tabular-nums text-sm text-white/70">({{ $daftar->total() }})</span></h2>
        <div class="panel-kaca mt-4 overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Nama</th><th>Usia</th><th>Profesi</th><th>Wilayah</th><th>{{ $kategoriPilih ? 'Level' : 'Minat prioritas' }}</th>@if ($kategoriPilih)<th>Prioritas lain</th>@endif<th class="text-right">Hadir</th><th>Pemateri</th></tr></thead>
                <tbody>
                    @forelse ($daftar as $u)
                        @php
                            $anak = $u->diBawah18();
                            $minatPilih = $kategoriPilih ? $u->minat->firstWhere('kategori', $kategoriPilih) : null;
                            $prioritasLain = $u->minat->where('prioritas', true)->reject(fn ($m) => $m->kategori === $kategoriPilih)->take(3);
                        @endphp
                        <tr data-baris-anggota>
                            <td class="whitespace-nowrap">
                                @can('lihat-data-pribadi')
                                    <a href="{{ route('admin.anggota.show', $u) }}" class="text-white hover:text-sky-200">{{ $u->namaPublik() }}</a>
                                @else
                                    <span class="text-white">{{ $u->namaPublik() }}</span>
                                @endcan
                            </td>
                            <td class="whitespace-nowrap text-xs">{{ $u->rentang_usia ?? '—' }}</td>
                            <td class="text-xs">{{ $anak ? '—' : ($u->profesi ?? '—') }}</td>
                            <td class="text-xs">{{ $anak ? '—' : ((strlen((string) $u->kode_wilayah) === 8 ? \App\Support\Wilayah::labelLengkap($u->kode_wilayah) : $u->wilayahPublik()) ?: '—') }}</td>
                            <td class="whitespace-nowrap text-xs">
                                @if ($kategoriPilih)
                                    {{ $minatPilih ? \App\Support\Minat::LEVEL[$minatPilih->level] ?? $minatPilih->level : '—' }}@if ($minatPilih?->prioritas) <span class="text-merek" title="Prioritas">★</span>@endif
                                @else
                                    {{ $prioritasLain->map(fn ($m) => \App\Support\Minat::semua()[$m->kategori]['singkat'] ?? $m->kategori)->join(', ') ?: '—' }}
                                @endif
                            </td>
                            @if ($kategoriPilih)
                                <td class="text-xs">
                                    @foreach ($prioritasLain as $mLain)<span class="lencana mr-1">{{ \App\Support\Minat::semua()[$mLain->kategori]['singkat'] ?? $mLain->kategori }}</span>@endforeach
                                </td>
                            @endif
                            <td class="text-right tabular-nums">{{ $u->jumlah_hadir }}</td>
                            <td class="text-xs">@if (in_array($u->bersedia_pemateri, ['ya', 'mungkin'], true))<span class="status {{ $u->bersedia_pemateri === 'ya' ? 'status--hijau' : '' }}">{{ $u->bersedia_pemateri === 'ya' ? 'Bersedia' : 'Mungkin' }}</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-white/70">Tidak ada anggota yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $daftar->links() }}
    </section>
@endsection

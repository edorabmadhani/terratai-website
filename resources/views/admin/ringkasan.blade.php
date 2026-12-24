@extends('layouts.admin')

@section('title', 'Minat anggota')

@section('isi')
    <h1 class="text-3xl">Minat anggota</h1>
    <p class="mt-2 text-sm text-white/70">Dari {{ $total }} jawaban survei{{ $belumKonfirmasi ? ' (termasuk '.$belumKonfirmasi.' impor Google Form yang belum dikonfirmasi pemiliknya)' : '' }}. Pakai ini untuk memilih tema, level, hari, dan format meetup.</p>

    @php
        $maksPrioritas = max(1, ...array_column($minat, 'prioritas'));
        $persen = fn ($n, $dari = null) => ($dari ?? $total) ? round($n / ($dari ?? $total) * 100) : 0;
        $adaKategoriBaru = false;
    @endphp

    <section class="panel-kaca mt-8 p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl">Kategori menurut prioritas</h2>
        </div>
        <p class="mt-2 max-w-3xl text-sm text-white/70">
            <strong class="text-white/80">Prioritas</strong> = berapa orang memasukkan kategori ini ke 3 pilihan utamanya. Ini dasar terbaik untuk memilih tema.
            Kolom <em>Memilih level</em> kurang membedakan: survei sebelum 23 November meminta level untuk semua kategori, jadi banyak yang mengisi "Pemula" di hampir semuanya.
        </p>
        <div class="mt-6 overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Kategori</th><th class="w-2/5">Prioritas</th><th>Memilih level</th><th>Sebaran level</th></tr></thead>
                <tbody>
                    @foreach ($minat as $slugK => $m)
                        @php
                            $jumlahK = $m['pemula'] + $m['menengah'] + $m['lanjut'];
                            $baru = in_array($slugK, \App\Support\Minat::TIDAK_DI_FORM_LAMA, true) && $belumKonfirmasi > 0;
                            $adaKategoriBaru = $adaKategoriBaru || $baru;
                            $ditanya = $baru ? $total - $belumKonfirmasi : $total;
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap text-white">{{ \App\Support\Minat::label($slugK) }}@if ($baru)<span class="text-merek" title="Tidak ada di Google Form lama">*</span>@endif</td>
                            <td>
                                {{-- Lebar batang lewat <meter> (tanpa style inline) --}}
                                <div class="flex items-center gap-3">
                                    <meter class="h-2 w-full" min="0" max="{{ $maksPrioritas }}" value="{{ $m['prioritas'] }}" aria-label="Prioritas {{ \App\Support\Minat::label($slugK) }}"></meter>
                                    <span class="w-8 shrink-0 text-right tabular-nums text-white">{{ $m['prioritas'] }}</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">{{ $jumlahK }} <span class="text-xs text-white/70">({{ $persen($jumlahK, $ditanya) }}%)</span></td>
                            <td class="whitespace-nowrap tabular-nums text-xs text-white/70">{{ $m['pemula'] }} pemula · {{ $m['menengah'] }} menengah · {{ $m['lanjut'] }} lanjut</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($adaKategoriBaru)
            <p class="mt-3 text-xs text-white/70"><span class="text-merek">*</span> Tidak ada di Google Form lama. Persentasenya dihitung dari {{ $total - $belumKonfirmasi }} orang yang ditanya, bukan {{ $total }}; {{ $belumKonfirmasi }} akun impor yang belum konfirmasi tidak pernah ditanya soal kategori ini.</p>
        @endif
    </section>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2 xl:grid-cols-4">
        @foreach (['Hari' => $hari, 'Waktu' => $waktu, 'Format' => collect($format)->mapWithKeys(fn ($n, $k) => [\App\Support\Survei::FORMAT[$k] => $n])->all(), 'Kabupaten/kota' => $domisili] as $judulKotak => $isiKotak)
            <section class="panel-kaca p-6">
                <h2 class="text-lg">{{ $judulKotak }}</h2>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($isiKotak as $labelI => $nI)
                        <li class="flex justify-between gap-3"><span class="text-white/75">{{ $labelI ?: '—' }}</span><span class="tabular-nums text-white">{{ $nI }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="panel-kaca p-6">
            <h2 class="text-lg">Tools yang sudah dipakai</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($tools as $namaTool => $nT)
                    <li class="flex justify-between gap-3"><span class="text-white/75">{{ $namaTool }}</span><span class="tabular-nums text-white">{{ $nT }} <span class="text-xs text-white/70">({{ $persen($nT) }}%)</span></span></li>
                @endforeach
            </ul>
        </section>
        <section class="panel-kaca p-6">
            <h2 class="text-lg">Profesi</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($profesi as $namaProfesi => $nP)
                    <li class="flex justify-between gap-3"><span class="text-white/75">{{ $namaProfesi ?: '—' }}</span><span class="tabular-nums text-white">{{ $nP }}</span></li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
        @foreach (['Calon pemateri & mentor' => [$pemateri, 'bersedia_pemateri', \App\Support\Survei::KESEDIAAN_PEMATERI], 'Calon pengurus' => [$pengurus, 'bersedia_pengurus', \App\Support\Survei::KESEDIAAN_PENGURUS]] as $judulCalon => [$calon, $kolom, $label])
            <section class="panel-kaca p-6">
                <h2 class="text-lg">{{ $judulCalon }} <span class="tabular-nums text-sm text-white/70">({{ $calon->count() }})</span></h2>
                <ul class="mt-4 divide-y divide-white/[0.06] text-sm">
                    @forelse ($calon as $c)
                        <li class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <span>
                                @can('lihat-data-pribadi')
                                    <a href="{{ route('admin.anggota.show', $c->id) }}" class="text-white hover:text-sky-200">{{ $c->nama }}</a>
                                @else
                                    <span class="text-white">{{ $c->namaPublik() }}</span>
                                @endcan
                                @if ($kolom === 'bersedia_pemateri' && $c->topik_pemateri)<span class="block text-xs text-white/70">{{ $c->topik_pemateri }}</span>@endif
                            </span>
                            <span class="flex items-center gap-2"><span class="status {{ $c->{$kolom} === 'ya' ? 'status--hijau' : '' }}">{{ $c->{$kolom} === 'ya' ? 'Bersedia' : 'Mungkin' }}</span>@can('lihat-data-pribadi')<span class="tabular-nums text-xs text-white/70">{{ $c->wa }}</span>@endcan</span>
                        </li>
                    @empty
                        <li class="py-3 text-white/70">Belum ada.</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
@endsection

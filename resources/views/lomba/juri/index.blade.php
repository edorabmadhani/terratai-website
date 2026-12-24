@extends('layouts.app')

@section('title', 'Penilaian juri | '.$situs->nama_pendek)

@section('isi')
    @php
        $bukaWib = ($lomba->juri_dibuka_at ?? $lomba->tenggat_at)->timezone('Asia/Jakarta');
    @endphp
    <section class="pb-24 pt-32 sm:pt-40">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <span class="label-mono">Dewan juri</span>
            <h1 class="mt-3 text-3xl">{{ $lomba->judul }}</h1>
            <p class="mt-2 text-sm text-white/70">Karya ditampilkan tanpa nama pembuat. Nilai tiap kriteria 1–10; kamu tidak melihat nilai juri lain.</p>

            @if (! $lomba->juriDibuka())
                <div class="panel-kaca mt-8 p-6 text-white/75">
                    Penilaian dibuka {{ $bukaWib->translatedFormat('l, j F Y') }} pukul {{ $bukaWib->format('H.i') }} WIB, setelah pengumpulan karya ditutup.
                </div>
            @elseif ($daftar->isEmpty())
                <div class="panel-kaca mt-8 p-6 text-white/75">Belum ada kiriman lengkap untuk dinilai.</div>
            @else
                <p class="mt-6 text-sm text-white/70">{{ count($sudahDinilai) }} dari {{ $daftar->count() }} karya sudah kamu nilai.
                    @if ($lomba->kurasi_dikunci_at)
                        <span class="status status--kuning ml-2">Kurasi sudah dikunci</span>
                    @endif
                </p>
                <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($daftar as $karyaJuri)
                        <li>
                            <a href="{{ route('lomba.juri.nilai', [$lomba, $karyaJuri->nomor]) }}" class="panel-kaca flex items-center justify-between p-4 hover:border-merek/50">
                                <span>{{ $karyaJuri->kode() }}</span>
                                @if (in_array($karyaJuri->id, $sudahDinilai, true))
                                    <span class="status status--hijau">Dinilai</span>
                                @else
                                    <span class="status">Belum</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endsection

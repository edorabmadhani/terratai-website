@extends('layouts.app')

@section('title', 'Kiriman karya | '.$situs->nama_pendek)

@section('isi')
    @php
        $tenggatWib = $lomba->tenggat_at->timezone('Asia/Jakarta');
        $bisaUbah = $alasanTutup === null;
        $daftarBerkas = $kiriman?->berkas ?? collect();
    @endphp
    <section class="pb-24 pt-32 sm:pt-40">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <a href="{{ route('lomba.show', $lomba) }}" class="inline-flex items-center gap-1.5 text-sm text-white/70 hover:text-white">
                <x-ikon nama="chevron-right" class="size-4 rotate-180" />{{ $lomba->judul }}
            </a>
            <h1 class="mt-4 text-3xl">Kiriman karyamu</h1>
            <p class="mt-2 text-sm text-white/70">Tenggat {{ $tenggatWib->translatedFormat('j F Y') }} pukul {{ $tenggatWib->format('H.i') }} WIB. Sampai tenggat, berkas dan filosofi masih bisa diganti.</p>
            @if ($kiriman?->dalamBatasKhusus())
                @php
                    $batasKhususWib = $kiriman->batas_khusus_at->timezone('Asia/Jakarta');
                @endphp
                <p class="mt-2 text-sm text-merek">Batas khusus untukmu dari panitia: {{ $batasKhususWib->translatedFormat('j F Y') }} pukul {{ $batasKhususWib->format('H.i') }} WIB.</p>
            @endif

            <div class="mt-6">@include('partials.flash')</div>

            @if ($juri)
                <div class="panel-kaca mt-6 p-6 text-white/75">Kamu terdaftar sebagai juri lomba ini, jadi tidak bisa mengirim karya.
                    @if ($lomba->juriDibuka())
                        <a href="{{ route('lomba.juri.index', $lomba) }}" class="text-merek underline">Buka halaman juri</a>
                    @endif
                </div>
            @else
                <div class="panel-kaca mt-6 p-6">
                    @if (! $kiriman)
                        <p class="text-white/70">Belum ada kiriman. Mulai dengan mengunggah logo di bawah.</p>
                    @elseif ($kekurangan === [])
                        <p class="flex items-center gap-2"><span class="status status--hijau">Lengkap</span><span class="text-sm text-white/70">Kirimanmu siap dinilai juri.</span></p>
                    @else
                        <p><span class="status status--kuning">Belum lengkap</span></p>
                        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-white/70">
                            @foreach ($kekurangan as $butirKurang)
                                <li>{{ $butirKurang }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if (! $bisaUbah)
                        <p class="mt-3 text-sm text-amber-200">{{ $alasanTutup }}</p>
                    @endif
                </div>

                <p class="mt-6 text-sm text-white/70"><x-ikon nama="lock" class="inline size-4 text-merek" /> Jangan tulis namamu di logo, filosofi, atau nama berkas: penilaian juri anonim.</p>

                @foreach (\App\Models\BerkasKiriman::JENIS as $kodeJenis => $labelJenis)
                    @php $berkasJenis = $daftarBerkas->where('jenis', $kodeJenis); @endphp
                    <div class="panel-kaca mt-4 p-6">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-lg">{{ $labelJenis }}@if ($kodeJenis !== 'lainnya')<span class="text-merek" aria-hidden="true"> *</span>@endif</h2>
                            <span class="text-xs text-white/70">{{ \App\Services\BerkasLomba::formatLabel($kodeJenis) }}, maks. {{ \App\Services\BerkasLomba::maksLabel() }}</span>
                        </div>
                        @if ($kodeJenis === 'logo')
                            <p class="mt-1 text-xs text-white/70">Minimal satu PNG (transparan) atau JPG. SVG boleh sebagai tambahan.</p>
                        @elseif ($kodeJenis === 'screenshot')
                            <p class="mt-1 text-xs text-white/70">Tangkapan layar proses desain di Figma, Illustrator, CorelDraw, Canva, dll.</p>
                        @endif
                        @if ($berkasJenis->isNotEmpty())
                            <ul class="mt-4 space-y-2">
                                @foreach ($berkasJenis as $berkasItem)
                                    <li class="flex items-center justify-between gap-3 rounded-lg border border-white/10 px-3 py-2">
                                        <a href="{{ route('lomba.berkas.lihat', [$lomba, $berkasItem]) }}" target="_blank" rel="noopener" class="flex min-w-0 items-center gap-3 hover:text-merek">
                                            @if ($berkasItem->pratinjau)
                                                <img src="{{ route('lomba.berkas.lihat', [$lomba, $berkasItem, 'pratinjau' => 1]) }}" alt="" class="size-10 rounded object-contain bg-white/5" loading="lazy">
                                            @else
                                                <x-ikon nama="file-text" class="size-6 shrink-0 text-white/70" />
                                            @endif
                                            <span class="truncate text-sm">{{ $berkasItem->nama_asli }}</span>
                                            <span class="shrink-0 text-xs text-white/70">{{ $berkasItem->ukuran >= 1048576 ? number_format($berkasItem->ukuran / 1048576, 1, ',', '.').' MB' : max(1, (int) round($berkasItem->ukuran / 1024)).' KB' }}</span>
                                        </a>
                                        @if ($bisaUbah)
                                            <form method="POST" action="{{ route('lomba.berkas.hapus', [$lomba, $berkasItem]) }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="tombol-kecil" aria-label="Hapus {{ $berkasItem->nama_asli }}"><x-ikon nama="trash-2" class="size-4" /></button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($bisaUbah)
                            <form method="POST" action="{{ route('lomba.berkas.unggah', $lomba) }}" enctype="multipart/form-data" class="mt-4" data-unggah-lomba>
                                @csrf
                                <input type="hidden" name="jenis" value="{{ $kodeJenis }}">
                                <label class="tombol-kecil cursor-pointer">
                                    <x-ikon nama="upload" class="size-4" /> Pilih berkas
                                    <input type="file" name="berkas" class="sr-only" accept="{{ collect(\App\Services\BerkasLomba::FORMAT[$kodeJenis])->map(fn ($e) => '.'.$e)->implode(',') }}" multiple>
                                </label>
                                <button type="submit" class="tombol-kecil" data-tanpa-js>Unggah</button>
                                <ul class="mt-3 space-y-1 text-sm" data-antrean aria-live="polite"></ul>
                            </form>
                        @endif
                    </div>
                @endforeach

                <form method="POST" action="{{ route('lomba.kiriman.simpan', $lomba) }}" class="panel-kaca mt-4 space-y-4 p-6" data-filosofi-lomba>
                    @csrf @method('PUT')
                    <x-bidang nama="filosofi" label="Filosofi logo" tipe="textarea" rows="8" :nilai="$kiriman?->filosofi" maxlength="5000" wajib
                        bantuan="Makna bentuk, simbol, dan warna, serta kaitannya dengan Terratai dan teknologi/AI. Minimal {{ \App\Services\LayananLomba::MIN_FILOSOFI }} karakter."
                        :disabled="! $bisaUbah" />
                    @if ($bisaUbah)
                        <button type="submit" class="tombol-utama">Simpan filosofi</button>
                    @endif
                </form>
            @endif
        </div>
    </section>
@endsection

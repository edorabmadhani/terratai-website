@extends('layouts.app')

@section('title', $isi['judul'].': contoh dan prompt | '.$situs->nama_pendek)
@section('deskripsi', $isi['deskripsi'])

@section('isi')
    <div class="mx-auto max-w-6xl px-4 pb-20 pt-28 sm:px-6">
        <div class="max-w-2xl">
            <h1 class="judul-bagian">{{ $isi['judul'] }}</h1>
            <p class="mt-5 text-lg leading-relaxed text-white/75">{{ $isi['pembuka'] }}</p>
        </div>

        <div class="mt-12">
            @foreach ($isi['contoh'] as [$namaContoh, $ketContoh, $promptContoh])
                <section class="grid gap-x-12 gap-y-5 border-t border-white/15 py-10 lg:grid-cols-[1fr_1.25fr]" aria-labelledby="contoh-{{ $loop->iteration }}">
                    <div>
                        <h2 id="contoh-{{ $loop->iteration }}" class="text-2xl">{{ $namaContoh }}</h2>
                        <p class="mt-3 leading-relaxed text-white/75">{{ $ketContoh }}</p>
                    </div>
                    <div class="pita rounded-2xl p-5 sm:p-6">
                        <p class="whitespace-pre-line leading-relaxed text-white/85">{{ $promptContoh }}</p>
                        <button type="button" class="salin-tombol tombol-kecil mt-5" data-salin="{{ $promptContoh }}" aria-describedby="contoh-{{ $loop->iteration }}"><x-ikon nama="copy" class="size-4" /><span data-salin-label aria-live="polite">Salin prompt</span></button>
                    </div>
                </section>
            @endforeach
        </div>

        <section class="border-t border-white/15 pt-10" aria-labelledby="judul-jaga">
            <h2 id="judul-jaga" class="judul-bagian">Yang perlu dijaga</h2>
            <dl class="mt-6 grid gap-8 md:grid-cols-3">
                @foreach ($isi['jaga'] as [$namaJaga, $ketJaga])
                    <div>
                        <dt class="font-judul text-xl font-semibold text-white">{{ $namaJaga }}</dt>
                        <dd class="mt-2 leading-relaxed text-white/75">{{ $ketJaga }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        @if ($acaraTerkait->isNotEmpty())
            <section class="mt-20" aria-labelledby="judul-acara-terkait">
                <h2 id="judul-acara-terkait" class="judul-bagian">Belajar langsung</h2>
                <ul class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
                    @foreach ($acaraTerkait as $acaraItem)
                        <li>@include('acara.kartu', ['acaraItem' => $acaraItem])</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($karyaTerkait->isNotEmpty())
            <section class="mt-20" aria-labelledby="judul-karya-terkait">
                <h2 id="judul-karya-terkait" class="judul-bagian">Karya anggota di bidang ini</h2>
                <ul class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
                    @foreach ($karyaTerkait as $karyaItem)
                        <li>@include('karya.kartu', ['karyaItem' => $karyaItem])</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="mt-20 rounded-2xl bg-biru-malam p-8 text-putih sm:p-12" aria-labelledby="judul-ajakan">
            <h2 id="judul-ajakan" class="judul-bagian text-putih">{{ $isi['ajakan'][0] }}</h2>
            <p class="mt-4 max-w-xl text-lg leading-relaxed">{{ $isi['ajakan'][1] }}</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('kemitraan') }}" class="tombol-balik">Ajak Terratai</a>
                <a href="{{ route('acara.index') }}" class="inline-flex min-h-11 items-center px-3 font-semibold text-putih underline underline-offset-4">Lihat acara</a>
            </div>
        </section>
    </div>
@endsection

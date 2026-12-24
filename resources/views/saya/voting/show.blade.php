@extends('layouts.saya')

@section('title', \Illuminate\Support\Str::limit($voting->judul, 50, '').' | Voting')

@section('isi-saya')
    <a href="{{ route('saya.voting.index') }}" class="inline-flex items-center gap-1.5 text-sm text-white/70 hover:text-white"><x-ikon nama="chevron-right" class="size-4 rotate-180" />Semua voting</a>
    <div class="mt-5 flex flex-wrap items-center gap-2">
        <span @class(['status', 'status--hijau' => $voting->dibuka()])>{{ $voting->statusLabel() }}</span>
        <span class="tabular-nums text-xs text-white/70">{{ $voting->dibuka() ? 'Ditutup' : 'Selesai' }} {{ $voting->selesai_at->translatedFormat('j M Y H.i') }} WIB</span>
    </div>
    <h1 class="mt-4 text-3xl">{{ $voting->judul }}</h1>
    @if ($voting->gambar)
        <div class="mt-5">
            <div data-galeri><a href="{{ $voting->gambar }}" data-foto="{{ $voting->judul }}" class="block"><img src="{{ $voting->gambar }}" alt="Gambar voting: {{ $voting->judul }}" class="max-h-96 w-full rounded-2xl object-cover"></a></div>
            @include('partials.lightbox', ['labelLightbox' => 'Gambar voting'])
        </div>
    @endif
    @if ($voting->deskripsi)
        <div class="isi-teks mt-5">{!! \App\Support\TeksRingan::html($voting->deskripsi) !!}</div>
    @endif

    @if ($voting->dibuka() && ! $sudahMemilih)
        <form method="POST" action="{{ route('saya.voting.pilih', $voting->slug) }}" class="panel-kaca mt-8 p-6" data-konfirmasi="Kirim pilihanmu? Pilihan tidak bisa diubah setelah dikirim.">
            @csrf
            <fieldset>
                <legend class="label">{{ $voting->jenis === 'banyak' ? 'Pilih '.($voting->maks_pilihan ? 'maksimal '.$voting->maks_pilihan : 'satu atau lebih') : 'Pilih satu' }}</legend>
                @php
                    $tipeInput = $voting->jenis === 'banyak' ? 'checkbox' : 'radio';
                    $bergambar = $voting->bergambar();
                @endphp
                <div @class(['mt-3', 'grid grid-cols-2 gap-3 sm:grid-cols-3' => $bergambar, 'space-y-2' => ! $bergambar]) @if ($bergambar) data-galeri @endif @if ($voting->jenis === 'banyak' && $voting->maks_pilihan) data-maks-pilih="{{ $voting->maks_pilihan }}" @endif>
                    @foreach ($voting->opsi as $o)
                        <label @class(['pilihan', 'pilihan-gambar' => $bergambar])>
                            <input type="{{ $tipeInput }}" name="opsi[]" value="{{ $o->id }}" @checked(in_array((string) $o->id, old('opsi', []), true)) @if ($voting->jenis === 'satu') required @endif>
                            @if ($bergambar)
                                @if ($o->gambar)
                                    <img src="{{ $o->gambar }}" alt="{{ $o->label }}" loading="lazy" class="aspect-square w-full rounded-lg object-cover">
                                    <a href="{{ $o->gambar }}" data-foto="{{ $o->label }}" class="absolute right-3 top-3 grid size-8 place-items-center rounded-full bg-black/60 text-putih hover:bg-black/80" aria-label="Perbesar gambar {{ $o->label }}"><x-ikon nama="maximize-2" class="size-4" /></a>
                                @else
                                    <span class="grid aspect-square w-full place-items-center rounded-lg bg-white/[0.04] text-white/30"><x-ikon nama="image" class="size-8" /></span>
                                @endif
                                <span class="px-1 pb-1 text-sm">{{ $o->label }}</span>
                            @else
                                {{ $o->label }}
                            @endif
                        </label>
                    @endforeach
                </div>
                @if ($bergambar)
                    @include('partials.lightbox', ['labelLightbox' => 'Gambar pilihan'])
                @endif
            </fieldset>
            <p class="mt-4 flex items-start gap-2 text-xs text-white/70">
                <x-ikon nama="{{ $voting->rahasia ? 'lock' : 'eye' }}" class="mt-0.5 size-4 shrink-0" />
                {{ $voting->rahasia
                    ? 'Voting rahasia: pilihanmu tidak disimpan atas namamu. Pengurus hanya melihat siapa yang sudah memilih dan jumlah suara.'
                    : 'Pengurus dapat melihat pilihanmu. Anggota lain hanya melihat jumlah suara.' }}
                Pilihan tidak bisa diubah setelah dikirim.
            </p>
            <button type="submit" class="tombol-beam mt-6 w-full sm:w-auto"><span>Kirim suara <x-ikon nama="arrow-right" class="size-4" /></span></button>
        </form>
    @elseif ($sudahMemilih && ! session('status'))
        <div class="pesan mt-8"><x-ikon nama="circle-check" class="size-5 text-emerald-300" /><p>Suaramu sudah tercatat.</p></div>
    @endif

    <section class="panel-kaca mt-8 p-6" aria-labelledby="judul-hasil">
        <h2 id="judul-hasil" class="text-xl">Hasil</h2>
        <div class="mt-5">
            @if ($hasilTerlihat)
                @include('voting.hasil', ['voting' => $voting, 'total' => $voting->pemilih_count, 'pilihanSaya' => $pilihanSaya])
            @else
                <p class="text-sm text-white/70">
                    {{ $voting->tampil_hasil === 'setelah_selesai' ? 'Hasil terlihat setelah voting ditutup.' : 'Hasil terlihat setelah kamu memilih.' }}
                    {{ $voting->pemilih_count }} anggota sudah memilih.
                </p>
            @endif
        </div>
    </section>
@endsection

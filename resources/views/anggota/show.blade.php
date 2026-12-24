@extends('layouts.app')

@section('title', \Illuminate\Support\Str::limit($anggota->nama, 40, '').' | Anggota '.$situs->nama_pendek)
@section('deskripsi', \Illuminate\Support\Str::limit($anggota->nama.' — '.($anggota->profesi ?? 'anggota').' dari '.$anggota->wilayahPublik().', anggota '.$situs->nama_komunitas.'. '.($anggota->bio ?? 'Lihat minat, karya, dan tulisannya.'), 158))
@if ($anggota->menungguKonfirmasi())
    @section('robots', 'noindex, follow')
@endif

@section('isi')
    <section class="relative isolate overflow-hidden pb-24 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
                @include('partials.avatar', ['orang' => $anggota, 'ukuran' => 'size-24 text-4xl', 'px' => 96])
                <div>
                    <h1 class="text-4xl sm:text-5xl">{{ $anggota->nama }}</h1>
                    <p class="mt-2 text-white/70">{{ $anggota->profesi }} · {{ $anggota->wilayahPublik() }}</p>
                    @if ($anggota->tampil_instagram && $anggota->instagram)
                        <a href="https://instagram.com/{{ $anggota->instagram }}" class="mt-2 inline-flex items-center gap-2 text-sm text-merek hover:text-white" rel="noopener nofollow" target="_blank"><x-ikon nama="instagram" class="size-4" />{{ '@'.$anggota->instagram }}</a>
                    @endif
                </div>
            </div>
            @if ($anggota->bio)
                <p class="mt-8 max-w-2xl leading-relaxed text-white/70">{{ $anggota->bio }}</p>
            @endif

            <section class="mt-12" aria-labelledby="judul-minat">
                <h2 id="judul-minat" class="label-mono">Minat & level</h2>
                <ul class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($anggota->minat->sortByDesc('prioritas') as $m)
                        <li class="flex items-center justify-between gap-3 rounded-xl border border-white/[0.06] bg-white/[0.02] px-4 py-3 text-sm">
                            <span class="flex items-center gap-2.5 text-white/80"><x-ikon :nama="\App\Support\Minat::semua()[$m->kategori]['ikon']" class="size-4 text-merek" />{{ \App\Support\Minat::label($m->kategori) }}</span>
                            <span class="status {{ $m->prioritas ? 'status--biru' : '' }}">{{ \App\Support\Minat::LEVEL[$m->level] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            @if ($karya->isNotEmpty())
                <section class="mt-12" aria-labelledby="judul-karya">
                    <h2 id="judul-karya" class="label-mono">Karya</h2>
                    <ul class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-2">
                        @foreach ($karya as $karyaItem)
                            <li>@include('karya.kartu', ['karyaItem' => $karyaItem])</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($tulisan->isNotEmpty())
                <section class="mt-12" aria-labelledby="judul-tulisan">
                    <h2 id="judul-tulisan" class="label-mono">Tulisan</h2>
                    <ul class="mt-4 space-y-3">
                        @foreach ($tulisan as $t)
                            <li><a href="{{ $t->url() }}" class="panel-kaca panel-kaca-hover block p-5"><span class="text-white">{{ $t->judul }}</span><span class="mt-1 block text-xs text-white/70">{{ $t->terbit_at->translatedFormat('j M Y') }}</span></a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </section>
@endsection

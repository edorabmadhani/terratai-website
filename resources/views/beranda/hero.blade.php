<section class="pb-14 pt-24 sm:pt-28 lg:pb-20" aria-labelledby="judul-hero">
    <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 sm:px-6 lg:grid-cols-[1.08fr_1fr] lg:gap-14">
        <div>
            <h1 id="judul-hero" class="judul-hero">
                {{ $situs->hero_judul }}
                <span class="block">{{ $situs->hero_judul_gradien }}</span>
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/75">{{ $situs->hero_deskripsi }}</p>
            <div class="mt-8 flex flex-row items-center gap-3 max-xs:flex-col max-xs:items-stretch">
                <a href="{{ route('gabung') }}" class="tombol-beam">Gabung Gratis</a>
                <a href="{{ route('acara.index') }}" class="tombol-kedua">Lihat Acara</a>
            </div>
            <p class="mt-6 text-sm text-white/70">
                @if ($berikutnya)
                    <a href="{{ $berikutnya->url() }}" class="inline-flex min-h-11 items-center gap-2 hover:text-white">
                        <x-ikon nama="calendar-days" class="size-4 shrink-0 text-merek" />
                        <span>Meetup berikutnya: <strong>{{ $berikutnya->mulai_at->translatedFormat('l, j F') }}</strong></span>
                    </a>
                @else
                    {{ $situs->lencana_bawaan }}
                @endif
            </p>
        </div>

        {{-- Foto meetup dari Pengaturan; sebelum diisi: lambang teratai besar (bukan foto stok) --}}
        @if ($situs->hero_foto)
            <img src="{{ $situs->hero_foto }}" alt="Suasana kegiatan {{ $situs->nama_komunitas }}" width="960" height="800" fetchpriority="high" class="aspect-[6/5] w-full rounded-2xl object-cover">
        @else
            <div class="relative grid aspect-[6/5] place-items-center overflow-hidden rounded-2xl bg-biru-malam text-putih max-lg:aspect-[16/9]" aria-hidden="true">
                @include('partials.teratai', ['kelas' => 'absolute -bottom-[62%] -left-[34%] w-[125%] max-w-none text-[#042d78]'])
                @include('partials.teratai', ['kelas' => 'relative h-[62%] w-auto'])
            </div>
        @endif
    </div>
</section>

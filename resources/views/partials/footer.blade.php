<footer class="relative z-[2] border-t border-white/15">
    <div class="mx-auto grid max-w-6xl grid-cols-2 gap-x-6 gap-y-10 px-4 py-16 sm:grid-cols-2 sm:gap-x-10 sm:px-6 lg:grid-cols-4">
        <div class="max-sm:col-span-2">
            @include('partials.logo')
            <p class="mt-4 max-w-xs text-sm leading-relaxed text-white/70">{{ $situs->tentang_singkat }}</p>
            <a href="{{ route('tentang') }}" class="tautan mt-2 inline-flex min-h-11 items-center text-sm font-semibold">Tentang kami</a>
            @if ($kanal = $situs->kanal())
                <ul class="mt-4 flex flex-wrap gap-2" aria-label="Kanal komunitas">
                    @foreach ($kanal as $k)
                        <li>
                            <a href="{{ $k['url'] }}" class="grid size-10 place-items-center rounded-full border border-white/10 bg-white/[0.03] text-white/70 transition-colors hover:border-merek/40 hover:text-white" @if (! str_starts_with($k['url'], 'mailto:')) rel="noopener" target="_blank" @endif aria-label="{{ $k['nama'] }}">
                                <x-ikon :nama="$k['ikon']" class="size-4" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            <p class="font-judul text-lg font-semibold text-white">Jelajah</p>
            <ul class="mt-2 text-sm">
                <li><a href="{{ route('acara.index') }}" class="inline-flex min-h-11 items-center text-white/75 hover:text-white">Semua acara</a></li>
                <li><a href="{{ route('program.index') }}" class="inline-flex min-h-11 items-center text-white/75 hover:text-white">Program</a></li>
                @foreach (\App\Support\UseCase::menu() as $itemUseCase)
                    <li><a href="{{ $itemUseCase['url'] }}" class="inline-flex min-h-11 items-center text-white/75 hover:text-white">{{ $itemUseCase['label'] }}</a></li>
                @endforeach
                <li><a href="{{ route('chapter') }}" class="inline-flex min-h-11 items-center text-white/75 hover:text-white">Chapter</a></li>
            </ul>
        </div>

        <div>
            <p class="font-judul text-lg font-semibold text-white">Anggota</p>
            <ul class="mt-2 text-sm">
                <li><a href="{{ route('gabung') }}" class="inline-flex min-h-11 items-center text-white/75 hover:text-white">Gabung gratis</a></li>
                <li><a href="{{ route('masuk') }}" class="inline-flex min-h-11 items-center text-white/75 hover:text-white">Masuk</a></li>
                <li><a href="{{ route('anggota.index') }}" class="inline-flex min-h-11 items-center text-white/75 hover:text-white">Direktori anggota</a></li>
                <li><a href="{{ route('pengurus') }}" class="inline-flex min-h-11 items-center text-white/75 hover:text-white">Pengurus pusat</a></li>
            </ul>
        </div>

        <div class="max-sm:col-span-2">
            <p class="font-judul text-lg font-semibold text-white">Kontak</p>
            <ul class="mt-2 text-sm">
                <li class="flex min-h-11 items-center text-white/75">Pusat: Purwokerto, Banyumas, Jawa Tengah</li>
                @if ($situs->email_kontak)
                    <li><a href="mailto:{{ $situs->email_kontak }}" class="inline-flex min-h-11 items-center text-white/75 hover:text-white">{{ $situs->email_kontak }}</a></li>
                @endif
                <li><a href="{{ route('kemitraan') }}" class="inline-flex min-h-11 items-center text-white/75 hover:text-white">Kemitraan</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/15">
        <p class="mx-auto max-w-6xl px-4 py-6 text-xs text-white/70 sm:px-6">© {{ now()->year }} {{ $situs->nama_komunitas }}</p>
    </div>
</footer>

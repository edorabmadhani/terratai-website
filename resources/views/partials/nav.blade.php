<header class="nav-utama fixed inset-x-0 top-0 z-[100]" data-nav>
    <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6" aria-label="Menu utama">
        @include('partials.logo')

        <ul class="hidden items-center gap-7 text-[0.95rem] font-medium lg:flex">
            @foreach (\App\Support\Navigasi::utama() as $item)
                @if (isset($item['anak']))
                    <li>
                        <details class="menu-hp relative" data-menu-hp>
                            <summary class="flex min-h-11 cursor-pointer items-center gap-1.5 text-white/80 transition-colors hover:text-merek">{{ $item['label'] }}<x-ikon nama="chevron-down" class="menu-panah size-4" /></summary>
                            <ul class="absolute left-1/2 top-12 w-72 -translate-x-1/2 rounded-2xl border border-white/10 bg-latar-2 p-2 shadow-xl">
                                @foreach ($item['anak'] as $anak)
                                    <li><a href="{{ $anak['url'] }}" @if (url()->current() === $anak['url']) aria-current="page" @endif class="block rounded-xl px-4 py-3 text-white hover:bg-white/5 aria-[current=page]:text-merek">{{ $anak['label'] }}<span class="mt-0.5 block text-sm font-normal text-white/70">{{ $anak['ket'] }}</span></a></li>
                                @endforeach
                            </ul>
                        </details>
                    </li>
                @else
                    <li><a href="{{ $item['url'] }}" @if (url()->current() === $item['url']) aria-current="page" @endif class="inline-flex min-h-11 items-center text-white/80 transition-colors hover:text-merek aria-[current=page]:text-merek">{{ $item['label'] }}</a></li>
                @endif
            @endforeach
        </ul>

        {{-- Di bawah 22rem (352px) jarak dirapatkan supaya logo tidak tertabrak tombol tema --}}
        <div class="flex items-center gap-2 max-[22rem]:gap-1">
            @include('partials.ganti-tema')
            @auth
                <details class="menu-hp relative" data-menu-hp>
                    <summary class="flex cursor-pointer items-center gap-2 rounded-full border border-white/10 bg-white/5 py-1 pl-1 pr-3 text-sm text-white" aria-label="Menu akun">
                        @include('partials.avatar', ['orang' => auth()->user(), 'ukuran' => 'size-8 text-sm', 'px' => 32])
                        <span class="hidden max-w-28 truncate sm:inline">{{ \Illuminate\Support\Str::before(auth()->user()->nama, ' ') }}</span>
                        <x-ikon nama="chevron-down" class="size-4 text-white/70" />
                    </summary>
                    <div class="absolute right-0 top-12 w-60 rounded-2xl border border-white/10 bg-latar-2 p-2 shadow-xl">
                        <ul class="flex flex-col text-sm">
                            @foreach (\App\Support\Navigasi::saya() as $item)
                                <li><a href="{{ route($item['rute']) }}" class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-white/75 hover:bg-white/5 hover:text-white"><x-ikon :nama="$item['ikon']" class="size-4" />{{ $item['label'] }}</a></li>
                            @endforeach
                            @can('akses-admin')
                                <li><a href="{{ route('admin.dasbor') }}" class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-sky-200 hover:bg-white/5"><x-ikon nama="shield-check" class="size-4" />Panel pengurus</a></li>
                            @endcan
                            <li class="mt-1 border-t border-white/10 pt-1">
                                <form method="POST" action="{{ route('keluar') }}">
                                    @csrf
                                    <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-left text-white/70 hover:bg-white/5 hover:text-white"><x-ikon nama="log-out" class="size-4" />Keluar</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </details>
            @else
                <a href="{{ route('masuk') }}" class="tombol-utama max-[22rem]:px-2.5">
                    Masuk
                </a>
            @endauth

            {{-- Hamburger di bawah 1024px. <details> agar tetap jalan tanpa JavaScript. --}}
            <details class="menu-hp relative lg:hidden" data-menu-hp>
                <summary class="grid size-10 cursor-pointer place-items-center rounded-full border border-white/10 bg-white/5 text-white" aria-label="Buka menu">
                    <x-ikon nama="menu" class="size-5" />
                </summary>
                <div class="absolute right-0 top-12 w-60 rounded-2xl border border-white/10 bg-latar-2 p-2 shadow-xl">
                    <ul class="flex flex-col">
                        @foreach (\App\Support\Navigasi::utama() as $item)
                            @if (isset($item['anak']))
                                <li>
                                    <p class="px-4 pt-3 text-sm font-semibold text-white">{{ $item['label'] }}</p>
                                    <ul class="mb-1 ml-4 border-l border-white/15 pl-1">
                                        @foreach ($item['anak'] as $anak)
                                            <li><a href="{{ $anak['url'] }}" @if (url()->current() === $anak['url']) aria-current="page" @endif class="flex min-h-11 items-center rounded-xl px-3 text-white/75 hover:bg-white/5 hover:text-white aria-[current=page]:text-merek">{{ $anak['label'] }}</a></li>
                                        @endforeach
                                    </ul>
                                </li>
                            @else
                                <li><a href="{{ $item['url'] }}" @if (url()->current() === $item['url']) aria-current="page" @endif class="flex min-h-11 items-center rounded-xl px-4 text-white/75 hover:bg-white/5 hover:text-white aria-[current=page]:text-merek">{{ $item['label'] }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </details>
        </div>
    </nav>
</header>

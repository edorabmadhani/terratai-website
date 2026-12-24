@extends('layouts.app')

@section('robots', 'noindex, nofollow')

@section('isi')
    <section class="relative isolate min-h-[80svh] overflow-hidden pb-24 pt-28 sm:pt-32">
        <div class="hero-pendar -z-10 opacity-60" aria-hidden="true"></div>
        <div class="mx-auto max-w-5xl px-4 sm:px-6">
            @if (auth()->user()->profilLengkap())
                <nav class="-mx-4 mb-8 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Menu anggota">
                    <ul class="flex gap-2">
                        @foreach (\App\Support\Navigasi::saya() as $item)
                            @php
                                // saya.karya.index aktif juga di saya.karya.create/edit
                                $polaRute = str_ends_with($item['rute'], '.index') ? \Illuminate\Support\Str::beforeLast($item['rute'], '.').'.*' : $item['rute'];
                                $aktifMenu = request()->routeIs($polaRute);
                            @endphp
                            <li>
                                <a href="{{ route($item['rute']) }}" @class(['tombol-kecil whitespace-nowrap', '!border-merek/50 !bg-merek/10' => $aktifMenu]) @if ($aktifMenu) aria-current="page" @endif>
                                    <x-ikon :nama="$item['ikon']" class="size-4" />{{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
            @include('partials.flash')
            @yield('isi-saya')
        </div>
    </section>
@endsection

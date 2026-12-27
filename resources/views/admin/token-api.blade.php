@extends('layouts.admin')

@section('title', 'Token API & MCP')

@section('isi')
    <h1 class="text-3xl">Token API & MCP</h1>
    <p class="mt-2 max-w-3xl text-sm text-white/70">
        Token pribadi untuk membaca dan mengubah panel lewat REST API (<code class="font-mono text-white/75">{{ url('/api/v1') }}</code>)
        atau MCP (<code class="font-mono text-white/75">{{ url('/mcp') }}</code>), misalnya dari Claude. Token hanya bisa melakukan yang dicentang
        <strong class="text-white/80">dan</strong> yang boleh dilakukan peranmu saat ini. Setiap aksi ubah tercatat di log audit atas namamu.
    </p>
    <p class="mt-2 max-w-3xl text-sm text-white/70">
        Untuk bot atau aplikasi yang hanya perlu tahu apakah sebuah email sudah menjadi anggota, ikuti <a href="{{ route('docs') }}" class="text-merek underline underline-offset-4">dokumentasi API cek email</a>.
    </p>

    @if ($tokenBaru)
        <section class="panel-kaca mt-6 border-amber-300/40 p-5" aria-labelledby="judul-token-baru">
            <h2 id="judul-token-baru" class="text-lg text-white">Token baru: salin sekarang</h2>
            <p class="mt-1 text-sm text-amber-100">Token ini tidak akan ditampilkan lagi. Simpan di pengelola sandi, jangan dikirim lewat chat grup.</p>
            <label class="sr-only" for="token-baru">Token API</label>
            <input id="token-baru" type="text" readonly value="{{ $tokenBaru }}" class="input mt-3 font-mono">
            <details class="mt-4 text-sm text-white/70">
                <summary class="cursor-pointer text-white">Cara memasang di Claude Code</summary>
                <pre class="terminal mt-2 overflow-x-auto p-3 text-xs">claude mcp add --transport http pwt-panel {{ url('/mcp') }} --header "Authorization: Bearer {{ $tokenBaru }}"</pre>
            </details>
        </section>
    @endif

    <section class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-[1fr_22rem]">
        <div>
            <h2 class="text-xl">Token milikku</h2>
            <div class="mt-4 space-y-3">
                @forelse ($milikku as $tokenItem)
                    @include('admin.partials.baris-token', ['tokenItem' => $tokenItem, 'tampilPemilik' => false])
                @empty
                    <div class="panel-kaca p-6 text-center text-white/70">Belum ada token.</div>
                @endforelse
            </div>

            @if ($semua->isNotEmpty())
                <h2 class="mt-10 text-xl">Token pengurus lain</h2>
                <p class="mt-1 text-sm text-white/70">Hanya superadmin yang melihat ini. Cabut token yang mencurigakan.</p>
                <div class="mt-4 space-y-3">
                    @foreach ($semua as $tokenItem)
                        @include('admin.partials.baris-token', ['tokenItem' => $tokenItem, 'tampilPemilik' => true])
                    @endforeach
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.token-api.store') }}" class="panel-kaca h-fit space-y-4 p-6">
            @csrf
            <h2 class="text-xl">Buat token</h2>
            <x-bidang nama="nama" label="Nama token" wajib maxlength="60" bantuan="Contoh: Claude Code laptop." />
            <fieldset>
                <legend class="label">Izin</legend>
                <p class="bantuan mb-2">Semua mati secara bawaan. Centang seperlunya saja.</p>
                @foreach ($izin as $kunciIzin => $infoIzin)
                    <label class="pilihan"><input type="checkbox" name="izin[]" value="{{ $kunciIzin }}" @checked(in_array($kunciIzin, old('izin', []), true))><span>{{ $infoIzin['label'] }}<span class="block text-xs text-white/70">{{ $infoIzin['keterangan'] }}</span></span></label>
                @endforeach
                @error('izin')<p class="galat">{{ $message }}</p>@enderror
                @error('izin.*')<p class="galat">{{ $message }}</p>@enderror
            </fieldset>
            <x-pilih nama="masa" label="Masa berlaku" :pilihan="\App\Models\TokenApi::MASA_BERLAKU" :nilai="old('masa', 90)" />
            <button type="submit" class="tombol-utama w-full justify-center">Buat token</button>
        </form>
    </section>
@endsection

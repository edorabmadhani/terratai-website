@extends('layouts.admin')

@section('title', 'Anggota')

@section('isi')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">Anggota</h1>
        @can('ekspor-data')<a href="{{ route('admin.anggota.ekspor', request()->query()) }}" class="tombol-kecil"><x-ikon nama="file-text" class="size-4" />Ekspor CSV (sesuai saringan)</a>@endcan
    </div>
    <form method="GET" class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-7">
        <label class="sr-only" for="cari">Cari</label>
        <input id="cari" name="cari" value="{{ $filter['cari'] ?? '' }}" class="input xl:col-span-2" placeholder="Nama, email, atau nomor WA">
        <label class="sr-only" for="peran">Peran</label>
        <select id="peran" name="peran" class="input">
            <option value="">Semua peran</option>
            @foreach (\App\Models\User::LABEL_PERAN as $nilaiP => $labelP)<option value="{{ $nilaiP }}" @selected(($filter['peran'] ?? '') === $nilaiP)>{{ $labelP }}</option>@endforeach
        </select>
        <label class="sr-only" for="minat">Minat</label>
        <select id="minat" name="minat" class="input">
            <option value="">Semua minat</option>
            @foreach (\App\Support\Minat::semua() as $slugK => $kat)<option value="{{ $slugK }}" @selected(($filter['minat'] ?? '') === $slugK)>{{ $kat['singkat'] }}</option>@endforeach
        </select>
        <label class="sr-only" for="kota">Kabupaten/kota</label>
        <select id="kota" name="kota" class="input">
            <option value="">Semua kabupaten/kota</option>
            @foreach ($pilihanKota as $kodeK => $namaK)<option value="{{ $kodeK }}" @selected(($filter['kota'] ?? '') === $kodeK)>{{ $namaK }}</option>@endforeach
        </select>
        <label class="sr-only" for="status">Status</label>
        <select id="status" name="status" class="input">
            <option value="">Semua status</option>
            <option value="belum-lengkap" @selected(($filter['status'] ?? '') === 'belum-lengkap')>Profil belum lengkap</option>
            <option value="impor" @selected(($filter['status'] ?? '') === 'impor')>Impor Google Form, belum konfirmasi</option>
            <option value="diblokir" @selected(($filter['status'] ?? '') === 'diblokir')>Diblokir</option>
        </select>
        <button type="submit" class="tombol-utama">Saring</button>
    </form>

    <div class="panel-kaca mt-6 overflow-x-auto">
        <table class="tabel">
            <thead><tr><th>Nama</th><th>WhatsApp</th><th>Domisili</th><th>Profesi</th><th>Peran</th><th>Bergabung</th></tr></thead>
            <tbody>
                @forelse ($daftar as $u)
                    <tr>
                        <td>
                            <a href="{{ route('admin.anggota.show', $u) }}" class="flex items-center gap-3 text-white hover:text-sky-200">
                                @include('partials.avatar', ['orang' => $u, 'ukuran' => 'size-8 text-xs', 'px' => 32])
                                <span><span class="block">{{ $u->nama }}</span><span class="block text-xs text-white/70">{{ $u->email }}</span></span>
                            </a>
                        </td>
                        <td class="whitespace-nowrap tabular-nums text-xs">{{ $u->wa ?? '—' }}</td>
                        <td>{{ $u->wilayahPublik() ?: '—' }}</td>
                        <td>{{ $u->profesi ?? '—' }}</td>
                        <td>
                            <span class="status {{ $u->tingkat() > 1 ? 'status--biru' : '' }}">{{ $u->peranLabel() }}</span>
                            @if ($u->diblokir_at)<span class="status status--merah">Diblokir</span>@endif
                            @if ($u->menungguKonfirmasi())<span class="status status--biru">Impor GForm</span>@elseif (! $u->profilLengkap())<span class="status status--kuning">Belum lengkap</span>@endif
                        </td>
                        <td class="whitespace-nowrap text-xs text-white/70">{{ $u->created_at->translatedFormat('j M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-white/70">Tidak ada anggota yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftar->links() }}
@endsection

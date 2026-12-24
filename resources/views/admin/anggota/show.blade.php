@extends('layouts.admin')

@section('title', $anggota->nama)

@section('isi')
    @php
        $u = $anggota;
        $baris = [
            'Email' => $u->email, 'WhatsApp' => $u->wa, 'Instagram' => $u->instagram ? '@'.$u->instagram : null,
            'Domisili' => \App\Support\Wilayah::labelLengkap($u->kode_wilayah).(strlen((string) $u->kode_wilayah) === 8 ? '' : ($u->kode_wilayah ? ' (kecamatan belum dipilih)' : $u->domisili)), 'Usia' => $u->rentang_usia, 'Orang tua/wali' => $u->nama_wali ? $u->nama_wali.' (setuju '.$u->setuju_wali_at?->translatedFormat('j M Y').')' : null,
            'Profesi' => $u->profesi, 'Nama di sertifikat' => $u->nama_sertifikat, 'Bio' => $u->bio,
            'Tools' => implode(', ', $u->tools ?? []), 'Topik lain' => $u->topik_lain, 'Harapan' => $u->harapan,
            'Format meetup' => \App\Support\Survei::FORMAT[$u->format_meetup] ?? null, 'Hari' => implode(', ', $u->hari ?? []), 'Waktu' => implode(', ', $u->waktu ?? []),
            'Jadi pemateri' => \App\Support\Survei::KESEDIAAN_PEMATERI[$u->bersedia_pemateri] ?? null, 'Topik pemateri' => $u->topik_pemateri,
            'Jadi pengurus' => \App\Support\Survei::KESEDIAAN_PENGURUS[$u->bersedia_pengurus] ?? null,
            'Tampil di direktori' => $u->tampil_di_direktori ? 'Ya' : 'Tidak', 'Persetujuan privasi' => $u->setuju_privasi_at?->translatedFormat('j M Y H.i').($u->versi_privasi ? ' (versi '.$u->versi_privasi.')' : ''),
            'Terakhir masuk' => $u->terakhir_masuk_at?->diffForHumans(),
        ];
    @endphp
    <a href="{{ route('admin.anggota.index') }}" class="text-sm text-white/70 hover:text-white">← Semua anggota</a>
    <div class="mt-4 flex flex-wrap items-center gap-5">
        @include('partials.avatar', ['orang' => $u, 'ukuran' => 'size-16 text-2xl', 'px' => 64])
        <div>
            <h1 class="text-3xl">{{ $u->nama }}</h1>
            <p class="mt-1 flex flex-wrap gap-2"><span class="status status--biru">{{ $u->peranLabel() }}</span>@if ($u->diblokir_at)<span class="status status--merah">Diblokir {{ $u->diblokir_at->translatedFormat('j M Y') }}</span>@endif @if ($u->urlProfil())<a href="{{ $u->urlProfil() }}" class="text-xs text-merek" target="_blank">profil publik</a>@endif</p>
        </div>
        @if (auth()->user()->can('kirim-email-ke', 'anggota') && ! $u->diblokir_at && $u->profil_lengkap_at)
            <a href="{{ route('admin.email.index', ['sasaran' => 'anggota', 'user_id' => $u->id]) }}" class="tombol-kecil sm:ml-auto"><x-ikon nama="mail" class="size-4" />Kirim email</a>
        @endif
    </div>

    <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <section class="panel-kaca p-6 xl:col-span-2">
            <h2 class="label-mono">Data profil (rahasia)</h2>
            <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-[11rem_1fr]">
                @foreach ($baris as $labelB => $nilaiB)
                    <dt class="text-white/70">{{ $labelB }}</dt><dd class="text-white/85">{{ $nilaiB ?: '—' }}</dd>
                @endforeach
            </dl>
            <h2 class="label-mono mt-8">Minat</h2>
            <ul class="mt-3 flex flex-wrap gap-2">
                @forelse ($u->minat as $m)
                    <li class="status {{ $m->prioritas ? 'status--biru' : '' }}">{{ \App\Support\Minat::semua()[$m->kategori]['singkat'] }} · {{ \App\Support\Minat::LEVEL[$m->level] }}{{ $m->prioritas ? ' ★' : '' }}</li>
                @empty
                    <li class="text-sm text-white/70">Belum mengisi.</li>
                @endforelse
            </ul>
        </section>

        <div class="space-y-6">
            @can('kelola-anggota')
                <section class="panel-kaca space-y-4 p-6">
                    <h2 class="text-lg">Peran</h2>
                    @php
                        $pilihanPeran = collect(\App\Models\User::LABEL_PERAN)->filter(fn ($l, $p) => $p === $u->peran || auth()->user()->can('ubah-peran', [$u, $p]))->all();
                        $bisaUbahPeran = count($pilihanPeran) > 1;
                    @endphp
                    @if ($bisaUbahPeran)
                        <form method="POST" action="{{ route('admin.anggota.peran', $u) }}" class="flex gap-2" data-konfirmasi="Ubah peran {{ $u->nama }}?">
                            @csrf @method('PATCH')
                            <label class="sr-only" for="peran-baru">Peran baru</label>
                            <select id="peran-baru" name="peran" class="input">
                                @foreach ($pilihanPeran as $nilaiP => $labelP)<option value="{{ $nilaiP }}" @selected($u->peran === $nilaiP)>{{ $labelP }}</option>@endforeach
                            </select>
                            <button type="submit" class="tombol-kecil">Simpan</button>
                        </form>
                    @else
                        <p class="text-sm text-white/70">Kamu tidak bisa mengubah peran akun ini.</p>
                    @endif
                    @can('blokir', $u)
                        <form method="POST" action="{{ route('admin.anggota.blokir', $u) }}" data-konfirmasi="{{ $u->diblokir_at ? 'Buka blokir' : 'Blokir' }} {{ $u->nama }}?">
                            @csrf @method('PATCH')
                            <input type="hidden" name="blokir" value="{{ $u->diblokir_at ? 0 : 1 }}">
                            <button type="submit" class="{{ $u->diblokir_at ? 'tombol-kecil' : 'tombol-bahaya' }}">{{ $u->diblokir_at ? 'Buka blokir' : 'Blokir akun' }}</button>
                        </form>
                    @endcan
                </section>
            @endcan
            <section class="panel-kaca p-6">
                <h2 class="text-lg">Riwayat acara</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse ($pendaftaran as $p)
                        <li><span class="text-white/85">{{ $p->acara->judul }}</span><br><span class="text-xs text-white/70">{{ $p->statusLabel() }}{{ $p->hadir_at ? ' · hadir' : '' }}{{ $p->pembayaran ? ' · '.$p->pembayaran->statusLabel() : '' }}</span></li>
                    @empty
                        <li class="text-white/70">Belum pernah mendaftar acara.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection

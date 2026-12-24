@extends('layouts.admin')

@section('title', 'Kirim email')

@section('isi')
    <h1 class="text-3xl">Kirim email</h1>
    <p class="mt-2 text-sm text-white/70">Email dikirim bertahap lewat antrean (±10 per menit). Kirim uji ke dirimu dulu untuk mengecek tampilannya. Tautan hanya boleh ke situs ini atau WhatsApp (grup/saluran resmi).</p>

    <form method="POST" action="{{ route('admin.email.kirim') }}" class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-3" data-konfirmasi="Kirim email ini sekarang? Email yang sudah terkirim tidak bisa ditarik.">
        @csrf
        <div class="panel-kaca space-y-5 p-6 xl:col-span-2">
            <x-bidang nama="subjek" label="Judul email" wajib maxlength="120" placeholder="Meetup Desember: daftar sekarang" />
            <x-bidang nama="isi" label="Isi email" tipe="textarea" rows="10" wajib maxlength="5000"
                bantuan="Pisahkan paragraf dengan baris kosong. Sapaan “Halo [nama]” dan salam penutup ditambahkan otomatis." />
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <x-bidang class="sm:col-span-2" nama="tautan" label="Tautan tombol (opsional)" tipe="url" maxlength="300" placeholder="{{ url('/acara') }}" />
                <x-bidang nama="label_tautan" label="Teks tombol" maxlength="40" placeholder="Lihat acara" />
            </div>
        </div>
        <div class="space-y-6">
            <div class="panel-kaca space-y-5 p-6">
                <x-pilih nama="sasaran" label="Kirim ke" :pilihan="$sasaran" :nilai="$pilih" wajib />

                @isset($sasaran['anggota'])
                    <div data-tampil-jika="sasaran=anggota" class="text-sm">
                        @if ($anggota)
                            <input type="hidden" name="user_id" value="{{ $anggota->id }}">
                            <p class="text-white/80">Ke <strong class="text-white">{{ $anggota->nama }}</strong></p>
                        @else
                            <p class="text-white/70">Buka <a href="{{ route('admin.anggota.index') }}" class="tautan">Anggota</a>, pilih orangnya, lalu klik <em>Kirim email</em>.</p>
                        @endif
                        @error('user_id')<p class="galat">{{ $message }}</p>@enderror
                    </div>
                @endisset

                @isset($sasaran['acara'])
                    <div data-tampil-jika="sasaran=acara" class="space-y-5">
                        <x-pilih nama="acara_id" label="Acara" :pilihan="$daftarAcara->mapWithKeys(fn ($a) => [$a->id => $a->judul.' ('.$a->mulai_at->translatedFormat('j M Y').')'])->all()" :nilai="$acara?->id" kosong="Pilih acara" />
                        <x-pilih nama="status_peserta" label="Peserta" :pilihan="\App\Models\SiaranEmail::STATUS_PESERTA" nilai="terdaftar" />
                    </div>
                @endisset

                @isset($sasaran['semua'])
                    <p data-tampil-jika="sasaran=semua" class="text-sm text-white/70">{{ $jumlahSemua }} anggota aktif menerima siaran (yang berhenti berlangganan dilewati). Maks. {{ \App\Services\LayananSiaran::BATAS['semua'] }} siaran per 24 jam.</p>
                @endisset

                <p data-tampil-jika="sasaran=uji" class="text-sm text-white/70">Dikirim hanya ke {{ auth()->user()->email }}.</p>
            </div>
            <button type="submit" class="tombol-utama"><x-ikon nama="mail" class="size-4" />Kirim</button>
        </div>
    </form>

    <section class="mt-12" aria-labelledby="judul-riwayat">
        <h2 id="judul-riwayat" class="text-xl">Riwayat</h2>
        @if ($riwayat->isEmpty())
            <p class="mt-3 text-sm text-white/70">Belum ada email yang dikirim.</p>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($riwayat as $s)
                    <li class="panel-kaca p-4 text-sm">
                        <details>
                            <summary class="flex cursor-pointer flex-wrap items-baseline justify-between gap-2">
                                <span class="text-white">{{ $s->subjek }}</span>
                                <span class="tabular-nums text-xs text-white/70">{{ $s->created_at->translatedFormat('j M Y H.i') }}</span>
                            </summary>
                            <p class="mt-2 text-xs text-white/70">{{ $s->sasaranLabel() }} · {{ $s->jumlah_penerima }} penerima · oleh {{ $s->pengirim?->nama ?? '—' }}</p>
                            <div class="mt-3 whitespace-pre-line text-white/75">{{ $s->isi }}</div>
                            @if ($s->tautan)<p class="mt-2 text-xs text-white/70">Tombol: {{ $s->label_tautan }} → {{ $s->tautan }}</p>@endif
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection

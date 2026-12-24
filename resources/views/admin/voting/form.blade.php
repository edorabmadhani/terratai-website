@extends('layouts.admin')

@section('title', $voting->exists ? 'Ubah voting' : 'Voting baru')

@section('isi')
    @php
        $formatWaktu = fn ($w) => $w?->format('Y-m-d\TH:i');
        // Baris pilihan: dari input lama (gagal validasi) atau yang tersimpan, ditambah baris kosong (tanpa JS tetap bisa menambah)
        $tersimpan = $voting->opsi->keyBy('id');
        $barisOpsi = is_array(old('opsi'))
            ? collect(old('opsi'))->map(fn ($b) => ['id' => $b['id'] ?? null, 'label' => $b['label'] ?? '', 'gambar' => $tersimpan->get($b['id'] ?? 0)?->gambar])
            : $voting->opsi->map(fn ($o) => ['id' => $o->id, 'label' => $o->label, 'gambar' => $o->gambar])->values();
        if (! $terkunci) {
            $mulaiKosong = ($barisOpsi->keys()->max() ?? -1) + 1;
            for ($i = 0; $i < min(20, max(4, $barisOpsi->count() + 1)) - $barisOpsi->count(); $i++) {
                $barisOpsi->put($mulaiKosong + $i, ['id' => null, 'label' => '', 'gambar' => null]);
            }
        }
        $galatOpsi = $errors->first('opsi');
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">{{ $voting->exists ? $voting->judul : 'Voting baru' }}</h1>
        @if ($voting->exists && $voting->status === 'terbit')
            <div class="flex flex-wrap gap-2">
                <button type="button" class="tombol-kecil" data-salin="{{ $voting->url() }}"><x-ikon nama="link" class="size-4" /><span data-salin-label>Salin tautan untuk anggota</span></button>
                @if ($voting->dibuka())
                    <form method="POST" action="{{ route('admin.voting.tutup', $voting) }}" data-konfirmasi="Tutup voting sekarang? Anggota tidak bisa memilih lagi.">
                        @csrf @method('PATCH')
                        <button type="submit" class="tombol-kecil">Tutup sekarang</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    @if ($voting->exists)
        <section class="panel-kaca mt-8 p-6" aria-labelledby="judul-hasil">
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <h2 id="judul-hasil" class="text-xl">Hasil <span @class(['status ml-2', 'status--hijau' => $voting->dibuka()])>{{ $voting->statusLabel() }}</span></h2>
                <p class="text-sm text-white/70">{{ $pemilih->count() }} dari {{ $jumlahAnggota }} anggota memilih</p>
            </div>
            <div class="mt-5">
                @include('voting.hasil', ['voting' => $voting, 'total' => $pemilih->count(), 'suaraPerOpsi' => $suaraPerOpsi])
            </div>
            @if ($voting->rahasia)
                <p class="mt-4 flex items-center gap-2 text-xs text-white/70"><x-ikon nama="lock" class="size-4" />Voting rahasia: sistem tidak menyimpan siapa memilih apa.</p>
            @endif
            @if ($pemilih->isNotEmpty())
                <details class="mt-5">
                    <summary class="cursor-pointer text-sm text-merek">Daftar yang sudah memilih ({{ $pemilih->count() }})</summary>
                    <ul class="mt-3 grid grid-cols-1 gap-1 text-sm sm:grid-cols-2">
                        @foreach ($pemilih as $p)
                            <li class="flex justify-between gap-3"><a href="{{ route('admin.anggota.show', $p->user_id) }}" class="text-white/80 hover:text-white">{{ $p->user?->nama ?? 'Akun dihapus' }}</a><span class="tabular-nums text-xs text-white/70">{{ $p->created_at->translatedFormat('j M H.i') }}</span></li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </section>
    @endif

    <form method="POST" action="{{ $voting->exists ? route('admin.voting.update', $voting) : route('admin.voting.store') }}" class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-3" enctype="multipart/form-data" data-batas-kirim="{{ 7 * 1024 }}">
        @csrf
        @if ($voting->exists) @method('PUT') @endif
        <div class="panel-kaca space-y-5 p-6 xl:col-span-2">
            <x-bidang nama="judul" label="Pertanyaan / judul" :nilai="$voting->judul" wajib maxlength="140" placeholder="Topik meetup Desember mau bahas apa?" />
            <x-bidang nama="deskripsi" label="Keterangan (opsional)" tipe="textarea" rows="4" :nilai="$voting->deskripsi" maxlength="3000" bantuan="Format: ## subjudul, - daftar, **tebal**, [teks](https://tautan)." />
            <div data-gambar-bidang>
                <label class="label" for="f-gambar">Gambar sampul (opsional)</label>
                <img @if ($voting->gambar) src="{{ $voting->gambar }}" @else hidden @endif data-pratinjau alt="" class="mb-3 max-h-48 rounded-xl object-cover">
                <input id="f-gambar" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="input" data-kecilkan="1600" aria-describedby="f-gambar-bantuan">
                <p id="f-gambar-bantuan" class="bantuan">Tampil di atas pertanyaan. JPG/PNG/WebP, maks. {{ \App\Services\PemrosesFoto::maksLabel() }}.</p>
                @if ($voting->gambar)
                    <label class="mt-2 flex items-center gap-2 text-xs text-white/70"><input type="checkbox" name="hapus_gambar" value="1"> Hapus gambar sampul</label>
                @endif
                @error('gambar')<p class="galat">{{ $message }}</p>@enderror
            </div>

            <fieldset>
                <legend class="label">Pilihan jawaban @unless ($terkunci)<span class="text-merek" aria-hidden="true">*</span>@endunless</legend>
                <p class="bantuan !mt-0">{{ $terkunci ? 'Terkunci karena sudah ada yang memilih (agar hasil tetap sah).' : '2 sampai 20 pilihan. Gambar opsional: bila ada pilihan bergambar, anggota memilih dari kartu gambar. Baris kosong diabaikan.' }}</p>
                @if ($galatOpsi)<p class="galat">{{ $galatOpsi }}</p>@endif
                @if ($terkunci)
                    <ul class="mt-3 space-y-2">
                        @foreach ($voting->opsi as $o)
                            <li class="flex items-center gap-3 rounded-xl border border-garis p-2 text-sm text-white/80">
                                @if ($o->gambar)<img src="{{ $o->gambar }}" alt="" class="size-12 rounded-lg object-cover">@endif
                                {{ $o->label }}
                            </li>
                        @endforeach
                    </ul>
                @else
                    <ol class="mt-3 space-y-3" data-opsi-daftar>
                        @foreach ($barisOpsi as $i => $b)
                            @include('admin.voting.baris-opsi', ['i' => $i, 'b' => $b, 'nomor' => $loop->iteration])
                        @endforeach
                    </ol>
                    <template data-opsi-templat>@include('admin.voting.baris-opsi', ['i' => '__i__', 'b' => ['id' => null, 'label' => '', 'gambar' => null], 'nomor' => null])</template>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <button type="button" class="tombol-kecil" data-opsi-tambah hidden><x-ikon nama="plus" class="size-4" />Tambah pilihan</button>
                        <label class="tombol-kecil cursor-pointer" data-opsi-banyak-bidang hidden><x-ikon nama="image-up" class="size-4" />Unggah banyak gambar
                            <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" data-opsi-banyak></label>
                        <span class="text-xs text-white/70" data-opsi-banyak-bidang hidden>Satu gambar jadi satu pilihan; nama berkas jadi nama awal pilihan.</span>
                    </div>
                @endif
            </fieldset>
        </div>
        <div class="space-y-6">
            <div class="panel-kaca space-y-5 p-6">
                <x-pilih nama="jenis" label="Jenis" :pilihan="\App\Models\Voting::JENIS" :nilai="$voting->jenis" wajib :disabled="$terkunci" />
                <x-bidang nama="maks_pilihan" label="Maksimal pilihan (jika boleh lebih dari satu)" tipe="number" :nilai="$voting->maks_pilihan" min="2" max="20" :disabled="$terkunci" bantuan="Kosongkan agar boleh memilih semua." />
                <x-pilih nama="tampil_hasil" label="Hasil terlihat oleh anggota" :pilihan="\App\Models\Voting::TAMPIL_HASIL" :nilai="$voting->tampil_hasil" wajib />
                <label class="pilihan"><input type="checkbox" name="rahasia" value="1" @checked(old('rahasia', $voting->rahasia)) @disabled($terkunci)>
                    <span>Voting rahasia <span class="block text-xs text-white/70">Pengurus tidak bisa melihat siapa memilih apa (cocok untuk pemilihan pengurus). Tanpa centang, pengurus melihat pilihan setiap anggota.</span></span></label>
                <div class="grid grid-cols-1 gap-5">
                    <x-bidang nama="mulai_at" label="Dibuka" tipe="datetime-local" :nilai="$formatWaktu($voting->mulai_at)" wajib :disabled="$terkunci" />
                    <x-bidang nama="selesai_at" label="Ditutup" tipe="datetime-local" :nilai="$formatWaktu($voting->selesai_at)" wajib />
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" name="aksi" value="terbit" class="tombol-utama">{{ $voting->status === 'terbit' ? 'Simpan' : 'Terbitkan' }}</button>
                @if ($voting->status !== 'terbit')
                    <button type="submit" name="aksi" value="draf" class="tombol-kecil">Simpan draf</button>
                @endif
            </div>
        </div>
    </form>

    @if ($voting->exists)
        <form method="POST" action="{{ route('admin.voting.destroy', $voting) }}" class="mt-10" data-konfirmasi="Hapus voting ini beserta hasilnya?">
            @csrf @method('DELETE')
            <button type="submit" class="tombol-bahaya">Hapus voting</button>
        </form>
    @endif
@endsection

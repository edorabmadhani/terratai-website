@extends('layouts.admin')

@section('title', 'Panduan pengurus')

@php
    use App\Models\JabatanPengurus;
    use App\Support\PanduanPengurus;

    $saya = auth()->user();
    $jabatanSaya = $saya->jabatanBerlaku();
    // Hak yang kamu pegang sekarang (admin/superadmin: semua)
    $hakSaya = collect(array_keys(PanduanPengurus::CARA))->filter(fn ($h) => $saya->can($h))->values();
@endphp

@section('isi')
    <h1 class="text-3xl">Panduan pengurus</h1>
    <p class="mt-2 max-w-3xl text-sm text-white/70">Tugas tiap jabatan, cara kerja di panel, dan aturan bersama. Hak panel mengikuti jabatan yang sedang kamu pegang dan hanya berlaku selama periode kepengurusan berjalan.</p>

    <section class="panel-kaca mt-6 p-6" aria-labelledby="judul-saya">
        <p class="label-mono">Kamu</p>
        <h2 id="judul-saya" class="mt-2 text-xl">
            @if ($jabatanSaya)
                {{ $jabatanSaya->label() }} · periode {{ $jabatanSaya->periode->nama }}
            @else
                {{ $saya->peranLabel() }}
            @endif
        </h2>
        @if ($jabatanSaya && ($tugas = PanduanPengurus::tugas($jabatanSaya->jabatan)))
            <h3 class="mt-4 text-sm text-white/70">Tugasmu</h3>
            <ul class="mt-2 space-y-2 text-sm">
                @foreach ($tugas as $t)
                    <li class="flex items-start gap-3 text-white/80"><x-ikon nama="check" class="mt-0.5 size-4 text-merek" />{{ $t }}</li>
                @endforeach
            </ul>
        @endif

        <h3 class="mt-6 text-sm text-white/70">Cara kerja di panel untuk hakmu</h3>
        <div class="mt-3 grid grid-cols-1 gap-3 lg:grid-cols-2">
            @forelse ($hakSaya as $hak)
                @php $cara = PanduanPengurus::CARA[$hak]; @endphp
                <div class="rounded-xl border border-garis p-4">
                    <div class="flex items-center justify-between gap-3">
                        <h4 class="text-base">{{ $cara['judul'] }}</h4>
                        @if ($cara['rute'])<a href="{{ route($cara['rute']) }}" class="tautan text-xs">Buka</a>@endif
                    </div>
                    <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-sm text-white/70">
                        @foreach ($cara['langkah'] as $langkah)
                            <li>{{ $langkah }}</li>
                        @endforeach
                    </ol>
                </div>
            @empty
                <p class="text-sm text-white/70">Belum ada hak kelola selain melihat ringkasan.</p>
            @endforelse
        </div>
    </section>

    <section class="panel-kaca mt-6 p-6" aria-labelledby="judul-aturan">
        <h2 id="judul-aturan" class="text-xl">Aturan bersama</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach (PanduanPengurus::ATURAN as $aturan)
                <li class="flex items-start gap-3 text-white/80"><x-ikon nama="shield-check" class="mt-0.5 size-4 shrink-0 text-merek" />{{ $aturan }}</li>
            @endforeach
        </ul>
    </section>

    <section class="mt-8" aria-labelledby="judul-semua">
        <h2 id="judul-semua" class="text-xl">Semua jabatan</h2>
        <p class="mt-1 text-sm text-white/70">Tugas dan hak panel tiap jabatan, supaya jelas siapa mengurus apa.</p>
        <div class="mt-4 grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
            @foreach (JabatanPengurus::semuaJabatan() as $kode => $nama)
                <details id="jabatan-{{ $kode }}" class="panel-kaca scroll-mt-24 p-5" @if ($jabatanSaya?->jabatan === $kode) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                        <span class="text-lg text-white">{{ $nama }}</span>
                        <x-ikon nama="chevron-down" class="size-4 text-white/70" />
                    </summary>
                    <h3 class="mt-4 text-sm text-white/70">Tugas</h3>
                    <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm text-white/75">
                        @foreach (PanduanPengurus::tugas($kode) as $t)
                            <li>{{ $t }}</li>
                        @endforeach
                    </ul>
                    <h3 class="mt-4 text-sm text-white/70">Hak di panel</h3>
                    <ul class="mt-2 flex flex-wrap gap-2">
                        @foreach (JabatanPengurus::hakUntuk($kode) as $hak)
                            <li class="status">{{ JabatanPengurus::KETERANGAN_HAK[$hak] ?? $hak }}</li>
                        @endforeach
                    </ul>
                    @unless (JabatanPengurus::inti($kode))
                        <p class="mt-3 text-xs text-white/70">Divisi: satu koordinator dan beberapa anggota divisi, hak panelnya sama.</p>
                    @endunless
                </details>
            @endforeach
        </div>
    </section>
@endsection

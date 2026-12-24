@extends('layouts.admin')

@section('title', 'Program')

@section('isi')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">Program</h1>
        <a href="{{ route('admin.program.create') }}" class="tombol-utama">Tambah program</a>
    </div>
    <p class="mt-2 max-w-2xl text-sm text-white/70">Kegiatan tetap yang tampil di <a href="{{ route('program.index') }}" class="tautan" target="_blank">/program</a>. Empat teratas yang bukan draf atau selesai juga tampil di beranda. Jadwalnya diisi lewat menu Acara, lalu pilih programnya.</p>

    <ul class="panel-kaca mt-6 divide-y divide-white/10">
        @forelse ($daftar as $programItem)
            <li class="flex flex-wrap items-center gap-x-5 gap-y-3 p-5">
                <x-ikon :nama="$programItem->ikon" class="size-6 shrink-0 text-merek" />
                <div class="min-w-0 flex-1 basis-60">
                    <h2 class="text-lg">{{ $programItem->nama }}</h2>
                    <p class="mt-1 text-sm text-white/70">{{ $programItem->acara_count }} acara · urutan {{ $programItem->urutan }}</p>
                </div>
                @include('program.status')
                <a href="{{ route('admin.program.edit', $programItem) }}" class="tombol-kecil" aria-label="Ubah {{ $programItem->nama }}">Ubah</a>
            </li>
        @empty
            <li class="p-8 text-center text-white/70">Belum ada program. Tambahkan yang pertama.</li>
        @endforelse
    </ul>
@endsection

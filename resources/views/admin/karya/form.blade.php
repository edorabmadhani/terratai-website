@extends('layouts.admin')

@section('title', 'Ubah karya')

@section('isi')
    <a href="{{ route('admin.karya.index', ['status' => $karya->status]) }}" class="text-sm text-white/70 hover:text-white">← Moderasi karya</a>
    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl">Ubah karya</h1>
            <p class="mt-1 text-sm text-white/70">oleh {{ $karya->pembuat?->nama ?? 'Anggota terhapus' }} · status: {{ $karya->statusLabel() }}. Perubahan oleh pengurus tidak mengubah status dan tercatat di log audit.</p>
        </div>
        @if ($karya->status === 'tayang')<a href="{{ $karya->url() }}" class="tombol-kecil" target="_blank">Lihat di etalase</a>@endif
    </div>
    <form method="POST" action="{{ route('admin.karya.update', $karya) }}" enctype="multipart/form-data" class="panel-kaca mt-8 max-w-2xl space-y-5 p-6 sm:p-8">
        @csrf @method('PUT')
        @include('partials.bidang-karya')
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="tombol-utama">Simpan perubahan</button>
            <a href="{{ route('admin.karya.index', ['status' => $karya->status]) }}" class="tombol-kecil">Batal</a>
        </div>
    </form>
@endsection

{{-- Pengganti foto sampul untuk tulisan tanpa foto: logo Terratai. $kelas: bentuk bingkai. --}}
<div class="pita grid aspect-video w-full place-items-center {{ $kelas ?? '' }}" aria-hidden="true">
    <span class="flex items-center gap-2">
        <img src="{{ asset('logo-terratai.svg') }}" alt="" width="64" height="64" class="lambang-warna size-16">
        @include('partials.teratai', ['kelas' => 'lambang-putih size-16'])
        <span class="logo-teks text-4xl">{{ $situs->nama_pendek }}</span>
    </span>
</div>

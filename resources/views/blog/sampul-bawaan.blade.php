{{-- Pengganti foto sampul untuk tulisan tanpa foto: logo Terratai. $kelas: bentuk bingkai. --}}
<div class="pita grid aspect-video w-full place-items-center {{ $kelas ?? '' }}" aria-hidden="true">
    <span class="flex items-center gap-4">
        <img src="{{ asset('logo-terratai.svg') }}" alt="" width="80" height="80" class="lambang-warna size-20">
        @include('partials.teratai', ['kelas' => 'lambang-putih size-20'])
        <span class="font-judul text-3xl font-semibold text-white">{{ $situs->nama_pendek }}</span>
    </span>
</div>

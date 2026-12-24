{{-- $orang: User; $ukuran: kelas Tailwind; $px: ukuran piksel; $publik: true di halaman publik (foto anak < 18 disembunyikan) --}}
<span class="avatar {{ $ukuran ?? 'size-10 text-base' }}">
    @if ($orang?->foto_url && ! (($publik ?? false) && $orang->diBawah18()))
        <img src="{{ $orang->foto_url }}" alt="" width="{{ $px ?? 40 }}" height="{{ $px ?? 40 }}" class="size-full object-cover" referrerpolicy="no-referrer" loading="lazy">
    @else
        {{ $orang?->inisial() ?? '?' }}
    @endif
</span>

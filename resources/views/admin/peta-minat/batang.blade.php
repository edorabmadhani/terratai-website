{{-- Kotak sebaran: label, batang <meter> (tanpa style inline), angka. Butuh $namaKotak, $isiKotak (label => angka). --}}
<section class="panel-kaca p-6">
    <h3 class="text-lg">{{ $namaKotak }}</h3>
    @php
        $maksKotak = max([1, ...array_values($isiKotak)]);
    @endphp
    <ul class="mt-4 space-y-2 text-sm">
        @forelse ($isiKotak as $labelKotak => $nKotak)
            <li class="grid grid-cols-[minmax(0,1fr)_5rem_2.5rem] items-center gap-3">
                <span class="truncate text-white/75">{{ $labelKotak ?: '—' }}</span>
                <meter class="h-2 w-full" min="0" max="{{ $maksKotak }}" value="{{ $nKotak }}" aria-label="{{ $namaKotak }}: {{ $labelKotak }}"></meter>
                <span class="text-right tabular-nums text-white">{{ $nKotak }}</span>
            </li>
        @empty
            <li class="text-white/70">Belum ada data.</li>
        @endforelse
    </ul>
</section>

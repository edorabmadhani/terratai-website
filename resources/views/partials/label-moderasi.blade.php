{{-- Hasil pemeriksaan otomatis terakhir untuk satu karya/tulisan. Variabel: $hasilAi (ModerasiOtomatis|null), $tipe, $id --}}
@if ($hasilAi)
    <details class="mt-2 text-xs">
        <summary class="cursor-pointer">
            <span @class(['status', 'status--hijau' => $hasilAi->hasil === 'lolos', 'status--kuning' => $hasilAi->hasil === 'tahan', 'status--merah' => $hasilAi->hasil === 'tolak'])>
                Periksa otomatis: {{ ['lolos' => 'aman', 'tahan' => 'perlu ditinjau', 'tolak' => 'berbahaya'][$hasilAi->hasil] ?? $hasilAi->hasil }}@if ($hasilAi->rincian['ai'] ?? null) · AI {{ round(($hasilAi->rincian['ai']['yakin'] ?? 0) * 100) }}%@endif
            </span>
            <span class="ml-1 text-white/70">{{ $hasilAi->created_at->diffForHumans() }}</span>
        </summary>
        <div class="mt-2 space-y-2 rounded-lg border border-white/10 bg-white/[0.03] p-3 text-white/70">
            <p>{{ $hasilAi->ringkasan }}</p>
            @foreach ($hasilAi->rincian['tautan'] ?? [] as $t)
                <p class="break-all tabular-nums text-[11px] text-white/70">
                    {{ implode(' → ', $t['langkah'] ?? [$t['awal'] ?? '']) }}
                    @if ($t['status'] ?? null) · HTTP {{ $t['status'] }}@endif
                    @if ($t['judul'] ?? null) · “{{ $t['judul'] }}”@endif
                    @if ($t['galat'] ?? null) · <span class="text-red-200">{{ $t['galat'] }}</span>@endif
                </p>
            @endforeach
        </div>
    </details>
@endif
<form method="POST" action="{{ route('admin.moderasi.periksa', [$tipe, $id]) }}" class="mt-1 inline">
    @csrf
    <button type="submit" class="inline-flex min-h-8 items-center text-xs text-white/70 underline-offset-2 hover:text-white hover:underline">{{ $hasilAi ? 'Periksa ulang otomatis' : 'Periksa otomatis' }}</button>
</form>

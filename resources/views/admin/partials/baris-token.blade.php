{{-- $tokenItem: TokenApi; $tampilPemilik: bool --}}
<article class="panel-kaca flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <span @class(['status', 'status--hijau' => $tokenItem->statusLabel() === 'Aktif', 'status--merah' => $tokenItem->statusLabel() !== 'Aktif'])>{{ $tokenItem->statusLabel() }}</span>
            <span class="text-white">{{ $tokenItem->nama }}</span>
            @if ($tokenItem->klien_id)<span class="status status--biru">OAuth</span>@endif
            <code class="font-mono text-xs text-white/70">{{ $tokenItem->awalan }}…</code>
            @if ($tampilPemilik)<span class="text-sm text-white/70">· {{ $tokenItem->pemilik?->nama ?? 'Akun terhapus' }}</span>@endif
        </div>
        <p class="mt-1 text-xs text-white/70">
            Izin: {{ collect($tokenItem->izin)->map(fn ($i) => \App\Api\Izin::DAFTAR[$i]['label'] ?? $i)->implode(', ') ?: '—' }}
            · Berlaku sampai {{ ($tokenItem->refresh_kedaluwarsa_at ?? $tokenItem->kedaluwarsa_at)?->translatedFormat('j M Y') ?? '—' }}
            · Terakhir dipakai {{ $tokenItem->terakhir_dipakai_at?->diffForHumans() ?? 'belum pernah' }}@if ($tokenItem->terakhir_ip) ({{ $tokenItem->terakhir_ip }})@endif
        </p>
    </div>
    @if (! $tokenItem->dicabut_at)
        <form method="POST" action="{{ route('admin.token-api.destroy', $tokenItem) }}" data-konfirmasi="Cabut token &quot;{{ $tokenItem->nama }}&quot;? Aplikasi yang memakainya langsung ditolak.">
            @csrf @method('DELETE')
            <button type="submit" class="tombol-bahaya">Cabut</button>
        </form>
    @endif
</article>

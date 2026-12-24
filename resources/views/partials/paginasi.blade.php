@if ($paginator->hasPages())
    <nav class="mt-10 flex items-center justify-between gap-3 text-sm" aria-label="Halaman">
        @if ($paginator->onFirstPage())
            <span class="tombol-kecil tombol-mati" aria-disabled="true">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="tombol-kecil" rel="prev">Sebelumnya</a>
        @endif
        <span class="text-xs text-white/70">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="tombol-kecil" rel="next">Berikutnya</a>
        @else
            <span class="tombol-kecil tombol-mati" aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif

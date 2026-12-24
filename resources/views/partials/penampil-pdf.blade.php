{{-- Penampil PDF karya lomba: <a data-buka-pdf="judul" href="…?baca=1"> dibuka di dialog ber-iframe (layar lebar, penunjuk
     presisi). Di HP / tanpa JS, tautan membuka PDF di tab baru seperti biasa (Android biasanya mengunduhnya). --}}
<dialog data-penampil-pdf aria-label="Penampil PDF" class="tema-gelap m-0 h-dvh max-h-none w-screen max-w-none overflow-hidden bg-black/95 p-0 text-white backdrop:bg-black/80">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between gap-3 border-b border-white/10 px-4 py-2">
            <p data-penampil-pdf-judul class="truncate text-xs text-white/70"></p>
            <div class="flex shrink-0 items-center gap-2">
                <a data-penampil-pdf-tab href="#" target="_blank" rel="noopener" class="tombol-kecil">Buka di tab baru</a>
                <button type="button" data-penampil-pdf-tutup aria-label="Tutup" class="grid size-10 place-items-center rounded-full bg-white/10 transition hover:bg-white/20">
                    <x-ikon nama="x" class="size-5" />
                </button>
            </div>
        </div>
        <iframe data-penampil-pdf-bingkai title="Isi PDF" class="w-full flex-1 bg-white"></iframe>
    </div>
</dialog>

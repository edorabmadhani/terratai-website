{{-- Lightbox untuk galeri foto: <ul data-galeri> berisi <a href="foto-penuh"><img alt></a> (atau <a data-foto="keterangan">). Tanpa JS, tautan membuka fotonya biasa. --}}
<dialog data-lightbox aria-label="{{ $labelLightbox ?? 'Foto kegiatan' }}" class="tema-gelap m-0 h-dvh max-h-none w-screen max-w-none overflow-hidden bg-black/95 p-0 text-white backdrop-blur-sm backdrop:bg-black/80">
    <figure class="flex h-full w-full flex-col items-center justify-center gap-3 px-3 py-14 sm:px-16" data-lightbox-latar>
        <img data-lightbox-gambar alt="" class="max-h-full max-w-full select-none rounded-lg object-contain">
        <figcaption data-lightbox-hitung class="text-xs text-white/70"></figcaption>
    </figure>
    <button type="button" data-lightbox-tutup aria-label="Tutup" class="absolute right-3 top-3 grid size-11 place-items-center rounded-full bg-white/10 transition hover:bg-white/20">
        <x-ikon nama="x" class="size-5" />
    </button>
    <button type="button" data-lightbox-geser="-1" aria-label="Foto sebelumnya" class="absolute left-2 top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-white/10 transition hover:bg-white/20 sm:left-4">
        <x-ikon nama="chevron-right" class="size-5 rotate-180" />
    </button>
    <button type="button" data-lightbox-geser="1" aria-label="Foto berikutnya" class="absolute right-2 top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-white/10 transition hover:bg-white/20 sm:right-4">
        <x-ikon nama="chevron-right" class="size-5" />
    </button>
</dialog>

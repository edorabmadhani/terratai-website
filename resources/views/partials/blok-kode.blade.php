{{-- Blok kode dengan tombol salin. $namaBlok: keterangan di atas kode, $isiBlok: teks kode. --}}
<figure class="terminal mt-5">
    <figcaption class="terminal-kepala justify-between text-sm text-white/75">
        {{ $namaBlok }}
        <button type="button" class="salin-tombol items-center gap-1.5 rounded-md px-2 py-1 hover:bg-white/10 hover:text-white" data-salin="{{ $isiBlok }}" aria-label="Salin kode {{ $namaBlok }}"><x-ikon nama="copy" class="size-4" /><span data-salin-label>Salin</span></button>
    </figcaption>
    <pre class="kode overflow-x-auto p-4" tabindex="0">{{ $isiBlok }}</pre>
</figure>

@php($tautanUndangan = route('gabung'))
<section id="mulai" class="bg-merek-tua text-putih" aria-labelledby="judul-mulai">
    <div class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-14 sm:px-6 sm:py-20 md:flex-row md:items-center md:justify-between">
        <div class="max-w-xl">
            <h2 id="judul-mulai" class="judul-bagian text-putih">Siap belajar AI bareng?</h2>
            <p class="mt-4 leading-relaxed text-putih/85">Masuk dengan akun Google, isi minat dan level, selesai dalam 3 menit. Ajak teman lewat tautan undangan.</p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-3">
            <a href="{{ route('gabung') }}" class="tombol-balik">Gabung Gratis</a>
            <button type="button" class="salin-tombol items-center gap-2 rounded-[0.65rem] border border-putih/50 px-5 py-3.5 font-semibold text-putih hover:bg-putih/10" data-salin="{{ $tautanUndangan }}">
                <x-ikon nama="copy" class="size-4" /><span data-salin-label>Salin undangan</span>
            </button>
        </div>
    </div>
</section>

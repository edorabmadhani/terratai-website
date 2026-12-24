@if ($tulisanTerbaru->isNotEmpty())
    <section id="tulisan" class="pb-16 pt-6 sm:pb-24" aria-labelledby="judul-tulisan">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <h2 id="judul-tulisan" class="judul-bagian">Tulisan terbaru</h2>
                <a href="{{ route('blog.index') }}" class="tautan font-semibold">Buka blog</a>
            </div>
            <ul class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
                @foreach ($tulisanTerbaru as $artikelItem)
                    <li>@include('blog.kartu', ['artikelItem' => $artikelItem])</li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

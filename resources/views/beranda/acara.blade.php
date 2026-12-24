@if ($mendatang->isNotEmpty())
    <section id="acara" class="pb-16 sm:pb-24" aria-labelledby="judul-acara">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <h2 id="judul-acara" class="judul-bagian">Acara terdekat</h2>
                <a href="{{ route('acara.index') }}" class="tautan font-semibold">Semua acara</a>
            </div>
            <ul class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
                @foreach ($mendatang as $acaraItem)
                    <li>@include('acara.kartu', ['acaraItem' => $acaraItem])</li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

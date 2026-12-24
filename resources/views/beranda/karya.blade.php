@if ($karyaTerbaru->isNotEmpty())
    <section id="karya" class="pb-14 pt-16 sm:pt-24" aria-labelledby="judul-karya">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <h2 id="judul-karya" class="judul-bagian">Karya anggota</h2>
                <a href="{{ route('karya.index') }}" class="tautan font-semibold">Semua karya</a>
            </div>
            <ul class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
                @foreach ($karyaTerbaru as $karyaItem)
                    <li>@include('karya.kartu', ['karyaItem' => $karyaItem])</li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

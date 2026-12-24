@if ($statistik->cukup())
    <section class="pita" aria-label="Terratai dalam angka">
        <dl class="mx-auto grid max-w-6xl grid-cols-3 gap-4 px-4 py-9 sm:px-6">
            @foreach ([['Anggota terdaftar', $statistik->anggota()], ['Kabupaten/kota asal', $statistik->daerah()], ['Acara terlaksana', $statistik->acaraTerlaksana()]] as [$labelAngka, $nilaiAngka])
                <div class="flex flex-col-reverse">
                    <dt class="mt-1 text-sm text-white/75 sm:text-base">{{ $labelAngka }}</dt>
                    <dd class="font-judul text-3xl font-bold tabular-nums text-white sm:text-5xl">{{ number_format($nilaiAngka, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif

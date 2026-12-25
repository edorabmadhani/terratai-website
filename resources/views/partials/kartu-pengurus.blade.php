<li class="panel-kaca flex flex-col p-5 {{ $kelas ?? '' }}">
    <p class="label-mono">{{ $pengurusItem->label() }}</p>
    <p class="mt-3 text-lg text-white">{{ $pengurusItem->user->nama }}</p>
    @if ($pengurusItem->nomorPublik())
        <a href="{{ $pengurusItem->tautanWa() }}" class="tautan mt-2 inline-flex items-center gap-2 text-sm" rel="noopener nofollow" target="_blank">
            <x-ikon nama="message-circle" class="size-4" />{{ $pengurusItem->nomorPublik() }}
        </a>
    @endif
</li>

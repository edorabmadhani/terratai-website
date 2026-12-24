@if (session('status') || $errors->any())
    <div class="mb-6 space-y-3" role="status" aria-live="polite">
        @if (session('status'))
            <div class="pesan"><x-ikon nama="circle-check" class="size-5 text-emerald-300" /><p>{{ session('status') }}</p></div>
        @endif
        @if ($errors->any())
            <div class="pesan pesan--galat">
                <x-ikon nama="shield" class="size-5 text-red-300" />
                <div>
                    <p>{{ $errors->count() > 1 ? 'Ada beberapa isian yang perlu diperbaiki:' : $errors->first() }}</p>
                    @if ($errors->count() > 1)
                        <ul class="mt-1 list-disc pl-5 text-sm">
                            @foreach (array_slice($errors->all(), 0, 6) as $pesanGalat)
                                <li>{{ $pesanGalat }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endif

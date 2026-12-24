{{--
    Tombol bagikan. Parameter: $url (tautan kanonik), $judul, $teks (pembuka pesan, tautan ditambahkan di akhir),
    $judulBagikan (opsional). Tanpa skrip pihak ketiga: hanya tautan ke halaman bagikan tiap platform.
--}}
@php
    $pesan = trim($teks)."\n".$url;
    $platform = [
        ['whatsapp', 'WhatsApp', 'https://wa.me/?text='.rawurlencode($pesan)],
        ['telegram', 'Telegram', 'https://t.me/share/url?url='.rawurlencode($url).'&text='.rawurlencode(trim($teks))],
        ['facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url)],
        ['logo-x', 'X', 'https://x.com/intent/post?text='.rawurlencode($judul).'&url='.rawurlencode($url)],
        ['threads', 'Threads', 'https://www.threads.net/intent/post?text='.rawurlencode($judul."\n".$url)],
    ];
@endphp
<section class="mt-8 border-t border-white/[0.08] pt-6" aria-label="{{ $judulBagikan ?? 'Bagikan' }}">
    <p class="label-mono">{{ $judulBagikan ?? 'Bagikan' }}</p>
    <ul class="mt-4 flex flex-wrap items-center gap-2">
        @foreach ($platform as [$ikon, $nama, $tautan])
            <li>
                <a href="{{ $tautan }}" class="tombol-bagikan" target="_blank" rel="noopener nofollow" aria-label="Bagikan ke {{ $nama }}" title="Bagikan ke {{ $nama }}">
                    <x-ikon nama="{{ $ikon }}" class="size-[18px]" />
                </a>
            </li>
        @endforeach
        <li>
            <button type="button" class="tombol-bagikan tombol-bagikan--teks" data-salin="{{ $url }}">
                <x-ikon nama="link" class="size-4" /><span data-salin-label aria-live="polite">Salin tautan</span>
            </button>
        </li>
        <li>
            <button type="button" class="tombol-bagikan tombol-bagikan--teks" data-bagikan="{{ $url }}" data-judul="{{ $judul }}" data-teks="{{ trim($teks) }}" hidden>
                <x-ikon nama="share-2" class="size-4" />Lainnya
            </button>
        </li>
    </ul>
</section>

<?php

namespace App\Services\Moderasi;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Google Safe Browsing Lookup API v4 (gratis untuk pemakaian non-komersial). Kunci lewat header, bukan query string. */
class SafeBrowsing
{
    private const TITIK = 'https://safebrowsing.googleapis.com/v4/threatMatches:find';

    public function __construct(private string $kunci) {}

    /**
     * @param  list<string>  $urls
     * @return list<array{url: string, ancaman: string}> kosong = bersih
     */
    public function periksa(array $urls): array
    {
        if ($urls === []) {
            return [];
        }
        $res = Http::timeout(8)->withHeaders(['X-Goog-Api-Key' => $this->kunci])->post(self::TITIK, [
            'client' => ['clientId' => 'komunitas-ai-purwokerto', 'clientVersion' => '1.0'],
            'threatInfo' => [
                'threatTypes' => ['MALWARE', 'SOCIAL_ENGINEERING', 'UNWANTED_SOFTWARE', 'POTENTIALLY_HARMFUL_APPLICATION'],
                'platformTypes' => ['ANY_PLATFORM'],
                'threatEntryTypes' => ['URL'],
                'threatEntries' => array_map(fn ($u) => ['url' => $u], array_values(array_unique($urls))),
            ],
        ]);
        if (! $res->successful()) {
            throw new RuntimeException('Safe Browsing menjawab HTTP '.$res->status());
        }

        return array_map(fn ($m) => ['url' => (string) ($m['threat']['url'] ?? ''), 'ancaman' => (string) ($m['threatType'] ?? '')], $res->json('matches') ?? []);
    }
}

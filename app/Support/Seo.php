<?php

namespace App\Support;

use App\Models\Acara;
use App\Models\Artikel;

/** Data terstruktur JSON-LD. Dirender di layout lewat @push('jsonld'). */
class Seo
{
    /** Gambar berbagi 1200×630 bila halaman dan Pengaturan tidak punya gambar. */
    public const GAMBAR_BAWAAN = '/og-terratai.png';

    private const LOGO_BAWAAN = '/logo-terratai.svg';

    /** Nama sebelum menjadi Terratai (24 Des 2026), agar mesin pencari mengaitkan keduanya. */
    private const NAMA_LAMA = 'Komunitas AI Purwokerto';

    public static function json(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    /** @return array<string, mixed> */
    public static function organisasi(Situs $situs): array
    {
        $sameAs = array_values(array_filter(array_map(
            fn ($k) => str_starts_with($k['url'], 'https://') ? $k['url'] : null,
            $situs->kanal(),
        )));

        return array_filter([
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'Organization',
                    '@id' => route('beranda').'#organisasi',
                    'name' => $situs->nama_komunitas,
                    'alternateName' => self::NAMA_LAMA,
                    'url' => route('beranda'),
                    'description' => $situs->tagline,
                    'areaServed' => 'Indonesia',
                    'sameAs' => $sameAs ?: null,
                    'email' => $situs->email_kontak ?: null,
                    'logo' => url($situs->logo_gambar ?: $situs->favicon_gambar ?: self::LOGO_BAWAAN),
                    'image' => url($situs->og_gambar ?: self::GAMBAR_BAWAAN),
                    'knowsAbout' => array_values(array_column(Minat::semua(), 'label')),
                    'location' => self::tempat($situs),
                ]),
                [
                    '@type' => 'WebSite',
                    '@id' => route('beranda').'#situs',
                    'name' => $situs->nama_komunitas,
                    'alternateName' => self::NAMA_LAMA,
                    'url' => route('beranda'),
                    'inLanguage' => 'id-ID',
                    'publisher' => ['@id' => route('beranda').'#organisasi'],
                ],
            ],
        ]);
    }

    /** Tempat & koordinat komunitas (SEO lokal / GEO) dari Pengaturan. @return array<string, mixed> */
    public static function tempat(Situs $situs): array
    {
        [$lintang, $bujur] = array_map('trim', array_pad(explode(',', $situs->geo_koordinat), 2, ''));

        return array_filter([
            '@type' => 'Place',
            'name' => $situs->geo_tempat,
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Purwokerto', 'addressRegion' => 'Jawa Tengah', 'addressCountry' => 'ID'],
            'geo' => $lintang !== '' && $bujur !== '' ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $lintang, 'longitude' => (float) $bujur] : null,
        ]);
    }

    /** @return array<string, mixed> */
    public static function artikel(Artikel $artikel, Situs $situs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'BlogPosting',
                    'headline' => $artikel->judul,
                    'description' => $artikel->ringkasan,
                    'datePublished' => $artikel->terbit_at->toIso8601String(),
                    'dateModified' => $artikel->updated_at->toIso8601String(),
                    'inLanguage' => 'id-ID',
                    'mainEntityOfPage' => $artikel->url(),
                    'image' => $artikel->foto_sampul ? [url($artikel->foto_sampul)] : null,
                    'author' => $artikel->penulis
                        ? array_filter(['@type' => 'Person', 'name' => $artikel->penulis->namaPublik(), 'url' => $artikel->penulis->urlProfil()])
                        : ['@type' => 'Organization', 'name' => $situs->nama_komunitas],
                    'publisher' => ['@type' => 'Organization', 'name' => $situs->nama_komunitas, 'url' => route('beranda')],
                ]),
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Blog', 'item' => route('blog.index')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $artikel->judul, 'item' => $artikel->url()],
                    ],
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function acara(Acara $acara, Situs $situs): array
    {
        $online = ['@type' => 'VirtualLocation', 'url' => $acara->url()];
        $offline = ['@type' => 'Place', 'name' => $acara->lokasi ?: 'Purwokerto', 'address' => $acara->lokasi ?: 'Purwokerto, Banyumas, Jawa Tengah'];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $acara->judul,
            'description' => $acara->ringkasan,
            'startDate' => $acara->mulai_at->toIso8601String(),
            'endDate' => $acara->selesai_at->toIso8601String(),
            'eventStatus' => $acara->batal() ? 'https://schema.org/EventCancelled' : 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => match ($acara->format) {
                'online' => 'https://schema.org/OnlineEventAttendanceMode',
                'hybrid' => 'https://schema.org/MixedEventAttendanceMode',
                default => 'https://schema.org/OfflineEventAttendanceMode',
            },
            'location' => match ($acara->format) {
                'online' => $online,
                'hybrid' => [$offline, $online],
                default => $offline,
            },
            'image' => $acara->foto ? [url($acara->foto)] : null,
            'organizer' => ['@type' => 'Organization', 'name' => $situs->nama_komunitas, 'url' => route('beranda')],
            'performer' => $acara->pemateri->map(fn ($p) => ['@type' => 'Person', 'name' => $p->nama])->all() ?: null,
            'offers' => [
                '@type' => 'Offer',
                'price' => (string) $acara->harga,
                'priceCurrency' => 'IDR',
                'url' => $acara->url(),
                'availability' => $acara->sisaKursi() === 0 ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
            ],
        ]);
    }
}

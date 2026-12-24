{{-- Tautan "Kembali" di halaman galat: hanya ke halaman di situs ini (Referer dari situs lain diabaikan) --}}
@php
    $kembali = url()->previous();
    if (parse_url($kembali, PHP_URL_HOST) !== request()->getHost() || $kembali === url()->current()) {
        $kembali = route('beranda');
    }
@endphp
<a href="{{ $kembali }}" class="tombol-kedua">Kembali</a>

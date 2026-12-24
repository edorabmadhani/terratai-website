@props(['nama', 'label', 'pilihan', 'nilai' => null, 'kosong' => null, 'bantuan' => null, 'wajib' => false])
@php
    $idBidang = 'f-'.$nama;
    $galat = $errors->first($nama);
    $isian = (string) old($nama, $nilai);
    // Daftar biasa (list) → nilai = label
    $opsi = array_is_list($pilihan) ? array_combine($pilihan, $pilihan) : $pilihan;
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $idBidang }}" class="label">{{ $label }}@if ($wajib)<span class="text-merek" aria-hidden="true"> *</span>@endif</label>
    <select id="{{ $idBidang }}" name="{{ $nama }}" class="input" @required($wajib) @if ($galat) aria-invalid="true" @endif {{ $attributes->except('class') }}>
        @if ($kosong !== null)
            <option value="">{{ $kosong }}</option>
        @endif
        @foreach ($opsi as $nilaiOpsi => $labelOpsi)
            <option value="{{ $nilaiOpsi }}" @selected($isian === (string) $nilaiOpsi)>{{ $labelOpsi }}</option>
        @endforeach
    </select>
    @if ($bantuan)
        <p class="bantuan">{{ $bantuan }}</p>
    @endif
    @if ($galat)
        <p class="galat">{{ $galat }}</p>
    @endif
</div>

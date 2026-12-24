@props(['nama', 'label', 'tipe' => 'text', 'nilai' => null, 'bantuan' => null, 'wajib' => false])
@php
    $kunci = trim(str_replace(['[', ']'], ['.', ''], $nama), '.');
    $idBidang = 'f-'.str_replace('.', '-', $kunci);
    $galat = $errors->first($kunci);
    $isian = $tipe === 'file' ? null : old($kunci, $nilai);
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $idBidang }}" class="label">{{ $label }}@if ($wajib)<span class="text-merek" aria-hidden="true"> *</span>@endif</label>
    @if ($tipe === 'textarea')
        <textarea id="{{ $idBidang }}" name="{{ $nama }}" class="input" @required($wajib) @if ($galat) aria-invalid="true" @endif @if ($bantuan) aria-describedby="{{ $idBidang }}-bantuan" @endif {{ $attributes->except('class') }}>{{ $isian }}</textarea>
    @else
        <input id="{{ $idBidang }}" type="{{ $tipe }}" name="{{ $nama }}" @if ($tipe !== 'file') value="{{ $isian }}" @endif class="input" @required($wajib) @if ($galat) aria-invalid="true" @endif @if ($bantuan) aria-describedby="{{ $idBidang }}-bantuan" @endif {{ $attributes->except('class') }}>
    @endif
    @if ($bantuan)
        <p id="{{ $idBidang }}-bantuan" class="bantuan">{{ $bantuan }}</p>
    @endif
    @if ($galat)
        <p class="galat">{{ $galat }}</p>
    @endif
</div>

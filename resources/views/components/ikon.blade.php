@props(['nama'])
@php($ikon = \App\Support\Ikon::ambil($nama))
{{-- Isi SVG berasal dari berkas tepercaya di resources/ikon/, bukan dari pengguna --}}
@if ($ikon['merek'])
    <svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">{!! $ikon['isi'] !!}</svg>
@else
    <svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $ikon['isi'] !!}</svg>
@endif

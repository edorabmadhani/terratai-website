@extends('layouts.app')

@push('jsonld')
    <script type="application/ld+json">{!! \App\Support\Seo::json(\App\Support\Seo::organisasi($situs)) !!}</script>
@endpush

{{-- Urutan bagian: docs/superpowers/specs/2026-12-24-redesign-terratai-design.md bagian 5. --}}
@section('isi')
    @include('beranda.hero')
    @include('beranda.angka')
    @include('beranda.program')
    @include('beranda.acara')
    @include('beranda.sebaran')
    @include('beranda.karya')
    @include('beranda.tulisan')
    @include('beranda.kemitraan')
    @include('beranda.kepengurusan')
    @include('beranda.cta')
@endsection

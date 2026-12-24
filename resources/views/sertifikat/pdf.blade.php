<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sertifikat {{ $sertifikat->nomor }}</title>
    {{-- Dokumen ini dirender dompdf (bukan browser): gaya inline di sini tidak terkena CSP situs. Versi terang agar hemat tinta. --}}
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #0f172a; }
        .halaman { position: relative; width: 297mm; height: 209mm; overflow: hidden; }
        .bingkai { position: absolute; top: 10mm; left: 10mm; right: 10mm; bottom: 10mm; border: 1.2mm solid #2563eb; }
        .bingkai-dalam { position: absolute; top: 13mm; left: 13mm; right: 13mm; bottom: 13mm; border: 0.3mm solid #0ea5e9; }
        .pita { position: absolute; top: 10mm; left: 10mm; width: 6mm; bottom: 10mm; background: #2563eb; }
        .isi { position: absolute; top: 26mm; left: 34mm; right: 30mm; }
        .merek { font-size: 13pt; font-weight: bold; letter-spacing: 2pt; color: #2563eb; }
        .merek-kecil { font-size: 8.5pt; color: #64748b; margin-top: 1mm; }
        .judul { margin-top: 12mm; font-size: 34pt; font-weight: bold; letter-spacing: 1pt; color: #0f172a; }
        .subjudul { font-size: 10pt; letter-spacing: 4pt; color: #0ea5e9; text-transform: uppercase; }
        .label { margin-top: 10mm; font-size: 10pt; color: #64748b; }
        .nama { margin-top: 2mm; font-size: 28pt; font-weight: bold; color: #1e3a8a; border-bottom: 0.4mm solid #cbd5e1; padding-bottom: 2mm; }
        .acara { margin-top: 6mm; font-size: 11.5pt; line-height: 1.5; color: #334155; }
        .acara b { color: #0f172a; }
        .kaki { position: absolute; left: 34mm; right: 30mm; top: 138mm; height: 46mm; }
        .ttd { position: absolute; left: 0; top: 8mm; width: 80mm; }
        .ttd img { height: 18mm; }
        .ttd-garis { border-top: 0.3mm solid #94a3b8; padding-top: 1.5mm; font-size: 10pt; font-weight: bold; }
        .ttd-jabatan { font-size: 8.5pt; color: #64748b; }
        .qr { position: absolute; right: 0; top: 0; width: 34mm; text-align: center; }
        .qr img { width: 30mm; height: 30mm; }
        .kode { font-size: 7.5pt; color: #475569; letter-spacing: 1pt; }
        .nomor { position: absolute; top: 26mm; right: 30mm; font-size: 8.5pt; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="halaman">
        <div class="bingkai"></div>
        <div class="bingkai-dalam"></div>
        <div class="pita"></div>
        <div class="nomor">No. {{ $sertifikat->nomor }}</div>
        <div class="isi">
            <div class="merek">{{ $situs->nama_pendek }}</div>
            <div class="merek-kecil">{{ $situs->nama_komunitas }}</div>
            <div class="judul">SERTIFIKAT</div>
            <div class="subjudul">{{ $sertifikat->peran === 'pemateri' ? 'Penghargaan Pemateri' : 'Keikutsertaan' }}</div>
            <div class="label">Diberikan kepada</div>
            <div class="nama">{{ $sertifikat->nama_tercetak }}</div>
            <div class="acara">
                atas partisipasinya sebagai <b>{{ strtolower($sertifikat->peranLabel()) }}</b> dalam
                <b>{{ $sertifikat->acara->judul }}</b>,<br>
                {{ $sertifikat->acara->mulai_at->translatedFormat('l, j F Y') }}{{ $sertifikat->acara->format === 'online' ? ' (daring)' : ($sertifikat->acara->lokasi ? ' di '.$sertifikat->acara->lokasi : '') }}.
            </div>
        </div>
        <div class="kaki">
            <div class="ttd">
                @if ($ttd)<img src="{{ $ttd }}" alt=""><br>@else<div style="height: 18mm"></div>@endif
                <div class="ttd-garis">{{ $situs->penandatangan_nama ?: $situs->nama_komunitas }}</div>
                <div class="ttd-jabatan">{{ $situs->penandatangan_jabatan }}</div>
            </div>
            <div class="qr">
                <img src="{{ $qr }}" alt=""><br>
                <span class="kode">{{ $sertifikat->kode_verifikasi }}</span>
            </div>
        </div>
    </div>
</body>
</html>

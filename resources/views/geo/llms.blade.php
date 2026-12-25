{{-- Teks biasa (Markdown) untuk asisten AI. {!! !!} aman: keluaran berjenis text/markdown, bukan HTML. --}}
# {!! $situs->nama_komunitas !!}

> {!! $ringkasan !!}

Komunitas belajar kecerdasan buatan (AI) yang berpusat di {!! $situs->geo_tempat !!}, dan terbuka untuk siapa saja di Indonesia. Sebelumnya bernama {!! $namaLama !!}. Keanggotaan gratis; sebagian acara khusus berbayar dan harganya tertera di halaman acara.

## Halaman utama

- [Beranda]({{ route('beranda') }}): profil komunitas, kegiatan, dan cara bergabung
- [Tentang kami]({{ route('tentang') }}): asal komunitas, untuk siapa, dan apa yang dilakukan
- [Program]({{ route('program.index') }}): program tetap, untuk siapa, bentuk kegiatannya, dan apa yang didapat peserta
- [Acara]({{ route('acara.index') }}): jadwal meetup, kelas online, dan workshop AI
- [Blog]({{ route('blog.index') }}): tips, tutorial, dan rekap meetup dari anggota
- [Karya anggota]({{ route('karya.index') }}): proyek AI buatan anggota
@foreach ($useCase as $u)
- [{!! $u['judul'] !!}]({{ $u['url'] }}): {!! $u['deskripsi'] !!}
@endforeach
- [Chapter]({{ route('chapter') }}): cara membuka chapter di kabupaten atau kota lain
- [Pengurus]({{ route('pengurus') }}): struktur kepengurusan
- [Direktori anggota]({{ route('anggota.index') }}): anggota komunitas beserta minat dan levelnya (tanpa data kontak)
- [Kemitraan]({{ route('kemitraan') }}): kerja sama dengan kampus, sekolah, UMKM, instansi, dan penyedia tempat
- [Verifikasi sertifikat]({{ route('sertifikat.cari') }}): cek keaslian sertifikat acara
- [Kebijakan privasi]({{ route('privasi') }})

## Topik yang dipelajari

{!! implode(', ', $kategori) !!}. Level: pemula, menengah, lanjut.

## Cara bergabung

Masuk dengan akun Google di {{ route('gabung') }}, lalu isi profil minat dan level (sekitar 3 menit). Gratis.
@if ($acara->isNotEmpty())

## Acara mendatang

@foreach ($acara as $a)
- [{!! $a->judul !!}]({{ $a->url() }}) — {!! $a->waktuLabel() !!}, {!! $a->formatLabel() !!}@if ($a->lokasi && $a->format !== 'online') di {!! $a->lokasi !!}@endif, {!! $a->hargaLabel() !!}
@endforeach
@endif
@if ($tulisan->isNotEmpty())

## Tulisan terbaru

@foreach ($tulisan as $t)
- [{!! $t->judul !!}]({{ $t->url() }}): {!! $t->ringkasan !!}
@endforeach
@endif

## Kontak

@if ($situs->email_kontak)
- Email: {!! $situs->email_kontak !!}
@endif
@foreach ($situs->kanal() as $k)
@if ($k['nama'] !== 'Email')
- {!! $k['nama'] !!}: {{ $k['url'] }}
@endif
@endforeach
- Form kemitraan: {{ route('kemitraan') }}

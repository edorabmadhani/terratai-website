{{-- docs.<domain>: tanpa sesi, tanpa GA4, noindex. Tautan ke situs memakai $situsUtama karena route() mengikuti host docs. --}}
@php
    $contohCurl = <<<TEKS
    curl -X POST {$alamatApi} \\
      -H "Authorization: Bearer kaip_TOKEN_KAMU" \\
      -H "Content-Type: application/json" \\
      -d '{"email": "nama@contoh.com"}'
    TEKS;
    $contohJawaban = <<<'TEKS'
    {
      "ok": true,
      "data": {
        "email": "nama@contoh.com",
        "anggota": true,
        "status": "aktif"
      },
      "pesan": null
    }
    TEKS;
    $contohGalat = <<<'TEKS'
    {
      "ok": false,
      "galat": {
        "kode": "parameter_tidak_valid",
        "pesan": "Format email tidak valid.",
        "bidang": { "email": ["Format email tidak valid."] }
      }
    }
    TEKS;
    $contohJs = <<<TEKS
    async function sudahAnggota(email) {
      const res = await fetch('{$alamatApi}', {
        method: 'POST',
        headers: {
          Authorization: `Bearer \${process.env.TERRATAI_TOKEN}`,
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({ email }),
      });
      const isi = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(isi.galat?.pesan ?? `HTTP \${res.status}`);
      return isi.data.anggota;
    }

    console.log(await sudahAnggota('nama@contoh.com'));
    TEKS;
    $contohPython = <<<TEKS
    import os
    import requests

    def sudah_anggota(email):
        res = requests.post(
            "{$alamatApi}",
            headers={
                "Authorization": f"Bearer {os.environ['TERRATAI_TOKEN']}",
                "Accept": "application/json",
            },
            json={"email": email},
            timeout=10,
        )
        res.raise_for_status()
        return res.json()["data"]["anggota"]

    print(sudah_anggota("nama@contoh.com"))
    TEKS;
    $daftarIsi = ['token' => 'Token', 'permintaan' => 'Permintaan', 'jawaban' => 'Jawaban', 'galat' => 'Galat', 'batas' => 'Batas pemakaian', 'contoh' => 'Contoh kode'];
@endphp
<!DOCTYPE html>
<html lang="id" @if ($tema = \App\Support\Tema::pilihan()) data-tema="{{ $tema }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>API cek email anggota — {{ $situs->nama_pendek }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @include('partials.meta-tema')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <a href="#isi" class="lewati">Lewati ke isi</a>
    <header class="nav-utama sticky top-0 z-[100]" data-nav>
        <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
            @include('partials.logo', ['tujuan' => $situsUtama])
            @include('partials.ganti-tema')
        </div>
    </header>

    <div class="mx-auto grid max-w-5xl grid-cols-1 gap-x-14 px-4 pt-10 pb-24 sm:px-6 sm:pt-14 lg:grid-cols-[11rem_minmax(0,1fr)]">
        <nav class="hidden lg:block" aria-label="Isi halaman">
            <ul class="sticky top-24 space-y-1 text-sm">
                @foreach ($daftarIsi as $kunciBagian => $namaBagian)
                    <li><a href="#{{ $kunciBagian }}" class="block py-1.5 text-white/70 hover:text-white">{{ $namaBagian }}</a></li>
                @endforeach
            </ul>
        </nav>

        <main id="isi" class="dokumen">
            <h1 class="judul-bagian">API cek email anggota</h1>
            <p class="mt-4 text-lg text-white/75">Kirim satu alamat email, lalu API menjawab apakah pemiliknya sudah menjadi anggota di {{ parse_url($situsUtama, PHP_URL_HOST) }}. Nama, nomor WhatsApp, dan data lain tidak ikut dikirim.</p>

            <section id="token" aria-labelledby="judul-token">
                <h2 id="judul-token">Token</h2>
                <p>Setiap permintaan memerlukan token. Token dibuat oleh admin atau pengurus yang boleh melihat data anggota: {{ collect($jabatan)->join(', ', ', dan ') }}.</p>
                <ol>
                    <li>Masuk ke panel pengurus, lalu buka <a href="{{ $situsUtama }}/admin/token-api">Token API &amp; MCP</a>.</li>
                    <li>Beri nama sesuai pemakaiannya, misalnya &ldquo;Bot grup WhatsApp&rdquo;.</li>
                    <li>Centang izin <strong>{{ $izin }}</strong> saja. Dengan izin ini, token tidak bisa membaca atau mengubah data lain.</li>
                    <li>Pilih masa berlaku, buat token, lalu salin. Token berawalan <code>kaip_</code> dan hanya tampil sekali.</li>
                </ol>
                <p>Simpan token di server. Jangan menaruhnya di aplikasi HP, JavaScript halaman web, atau repo publik. Kalau bocor, cabut dari halaman yang sama.</p>
                @if ($situs->email_kontak)
                    <p>Tidak punya akses panel? Minta token ke <a href="mailto:{{ $situs->email_kontak }}">{{ $situs->email_kontak }}</a>.</p>
                @endif
            </section>

            <section id="permintaan" aria-labelledby="judul-permintaan">
                <h2 id="judul-permintaan">Permintaan</h2>
                <p><code>POST {{ $alamatApi }}</code></p>
                @include('partials.blok-kode', ['namaBlok' => 'curl', 'isiBlok' => $contohCurl])
                <dl>
                    <div><dt><code>Authorization</code></dt><dd>Header wajib. Isinya <code>Bearer</code>, spasi, lalu token.</dd></div>
                    <div><dt><code>Content-Type</code></dt><dd>Header wajib. Isinya <code>application/json</code>.</dd></div>
                    <div><dt><code>email</code></dt><dd>Wajib, di isi JSON. Satu alamat per permintaan. Huruf besar dan kecil dianggap sama.</dd></div>
                </dl>
                <p>Anggota masuk ke situs dengan akun Google, jadi yang dicocokkan adalah email akun Google itu. Orang yang memakai email lain akan dijawab belum terdaftar.</p>
            </section>

            <section id="jawaban" aria-labelledby="judul-jawaban">
                <h2 id="judul-jawaban">Jawaban</h2>
                @include('partials.blok-kode', ['namaBlok' => '200 OK', 'isiBlok' => $contohJawaban])
                <p>Untuk memutuskan sudah anggota atau belum, cukup baca <code>anggota</code>. Isian <code>status</code> menjelaskan alasannya:</p>
                <dl>
                    <div><dt><code>aktif</code></dt><dd>Sudah menjadi anggota dan profilnya lengkap. <code>anggota</code> bernilai <code>true</code>.</dd></div>
                    <div><dt><code>belum_lengkap</code></dt><dd>Emailnya ada di situs, tetapi profilnya belum diisi atau dikonfirmasi. <code>anggota</code> bernilai <code>false</code>.</dd></div>
                    <div><dt><code>tidak_ada</code></dt><dd>Emailnya tidak terdaftar, atau akunnya diblokir. <code>anggota</code> bernilai <code>false</code>.</dd></div>
                </dl>
            </section>

            <section id="galat" aria-labelledby="judul-galat">
                <h2 id="judul-galat">Galat</h2>
                <p>Permintaan yang gagal dijawab dengan <code>ok: false</code> dan penjelasan di <code>galat</code>.</p>
                @include('partials.blok-kode', ['namaBlok' => '422', 'isiBlok' => $contohGalat])
                <dl>
                    <div><dt>401 <code>token_tidak_sah</code></dt><dd>Token salah, dicabut, atau kedaluwarsa, atau pembuatnya bukan pengurus lagi. Buat token baru.</dd></div>
                    <div><dt>403 <code>izin_token</code></dt><dd>Token tidak punya izin {{ $izin }}, atau pembuatnya tidak lagi berhak melihat data anggota.</dd></div>
                    <div><dt>405 <code>metode_salah</code></dt><dd>Permintaan dikirim dengan GET. Pakai POST.</dd></div>
                    <div><dt>422 <code>parameter_tidak_valid</code></dt><dd><code>email</code> kosong atau formatnya salah.</dd></div>
                    <div><dt>429</dt><dd>Batas pemakaian terlewati. Tunggu selama detik yang tertulis di header <code>Retry-After</code>.</dd></div>
                    <div><dt>503</dt><dd>Situs sedang diperbarui, biasanya kurang dari satu menit. Coba lagi.</dd></div>
                </dl>
                <p>Jawaban 429 dan 503 tidak memuat <code>galat</code>, jadi periksa kode HTTP-nya lebih dulu.</p>
            </section>

            <section id="batas" aria-labelledby="judul-batas">
                <h2 id="judul-batas">Batas pemakaian</h2>
                <p>Setiap token boleh mengirim 30 permintaan per menit dan 3.000 per hari.</p>
            </section>

            <section id="contoh" aria-labelledby="judul-contoh">
                <h2 id="judul-contoh">Contoh kode</h2>
                <p>Kedua contoh membaca token dari variabel lingkungan <code>TERRATAI_TOKEN</code>.</p>
                @include('partials.blok-kode', ['namaBlok' => 'JavaScript (Node.js 18 ke atas)', 'isiBlok' => $contohJs])
                @include('partials.blok-kode', ['namaBlok' => 'Python (pustaka requests)', 'isiBlok' => $contohPython])
            </section>
        </main>
    </div>
</body>
</html>

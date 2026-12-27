# API & MCP panel pengurus

Semua fitur panel pengurus (`/admin`) bisa dibaca dan diubah lewat REST API dan MCP (Model Context Protocol). Dua pintu ini memakai satu daftar aksi (`app/Api/Katalog.php`). Aksi ubah memanggil controller panel yang sama, jadi validasi, aturan kursi/refund/sertifikat, email, dan log audit sama persis dengan klik di panel.

## Token

1. Masuk ke panel, buka **Token API & MCP** (`/admin/token-api`).
2. Isi nama (misal "Claude Code laptop"), centang izin seperlunya, pilih masa berlaku (30 hari, 90 hari, atau 1 tahun).
3. Salin token (`kaip_…`). Token hanya ditampilkan sekali; yang disimpan hanya hash-nya.

Aturan:

- Token hanya bisa melakukan yang dicentang **dan** yang boleh dilakukan peran pemiliknya **saat ini**. Turun peran, diblokir, atau profil tidak lengkap = token langsung ditolak.
- Maksimal 10 token aktif per orang. Token dicabut pemiliknya atau superadmin (superadmin melihat token semua pengurus).
- Setiap aksi ubah tercatat di log audit atas nama pemilik token, dengan `lewat_token` berisi nama token, plus baris `api.<aksi>`.
- Batas: 120 baca/menit, 30 ubah/menit, 3.000 permintaan/hari per token.

| Izin | Isi | Peran minimal |
|---|---|---|
| `baca` | Membaca semua fitur panel (tanpa data pribadi) | pengurus |
| `anggota-pribadi` | Ikut membaca email, WA, Instagram, usia, nama wali, kontak pengaju kemitraan & chapter | pengurus |
| `cek-email` | Hanya `cek_email`: apakah satu email sudah menjadi anggota. Tidak membuka aksi lain; dokumentasi untuk pemakainya di `https://docs.domain-kamu` | pemegang hak `lihat-data-pribadi` |
| `acara` | Program (`buat_program`, `ubah_program`, `hapus_program`), acara (isian `program_id` opsional), presensi, keluarkan peserta, sertifikat, hapus foto kegiatan (terbitkan/cabut sertifikat juga butuh hak `kelola-sertifikat`) | pengurus |
| `konten` | Moderasi & ubah karya, blog, hapus komentar, periksa ulang moderasi AI | pengurus |
| `voting` | Buat, ubah, tutup, hapus voting | pengurus |
| `kemitraan` | Tangani & hapus pengajuan kemitraan | pengurus |
| `email` | `kirim_email` ke satu anggota / semua anggota (hak `kirim-email`: admin, Ketua, Sekretaris Jenderal) atau peserta acara (hak `kelola-acara`), plus `uji` ke diri sendiri; baca riwayat lewat `daftar_email` (izin `baca`). Tautan hanya ke domain situs; batas per 24 jam: semua 2, per acara 3, satu anggota 20, uji 10 | pengurus |
| `pembayaran` | Tandai lunas, tolak bukti, catat refund (**wajib `alasan_api`**) | admin |
| `anggota-kelola` | Ubah peran, blokir (**wajib `alasan_api`**) | admin |
| `kepengurusan` | Undang, batalkan undangan, copot pengurus: `undang_pengurus`, `batalkan_undangan_pengurus`, `copot_pengurus`; baca `daftar_kepengurusan`; setujui/tolak/nonaktifkan chapter: `putuskan_chapter`, baca `daftar_chapter` (**wajib `alasan_api`**) | admin, Ketua, Sekretaris Jenderal |
| `pengaturan` | Ubah pengaturan situs & mode moderasi AI (**wajib `alasan_api`**) | admin |

Kolom "minimal peran" berlaku untuk admin/superadmin. Pengurus berjabatan mendapat izin sesuai jabatannya (lihat `JabatanPengurus::HAK` atau `daftar_kepengurusan` → `hak_per_jabatan`); menerima undangan tetap dilakukan anggota sendiri di situs, tidak lewat API.

Log audit hanya bisa dibaca superadmin. Kunci API moderasi AI, unggah gambar/foto, unduh bukti transfer, unduh PDF sertifikat, ekspor CSV, dan daftar nama anggota per minat (Peta minat) **tidak** tersedia lewat API; pakai panel.

## REST API

Basis: `https://domain-kamu/api/v1`, header `Authorization: Bearer kaip_…`.

| Permintaan | Isi |
|---|---|
| `GET /api/v1` | Pemilik token, izin aktif, dan daftar aksi yang boleh dipakai beserta parameternya |
| `GET /api/v1/{aksi}?param=…` | Aksi baca |
| `POST /api/v1/{aksi}` (JSON) | Aksi ubah, dan `cek_email` (aksi baca yang memakai POST agar email tidak tercatat di log alamat) |

Jawaban:

```json
{"ok": true, "data": {"…": "…"}, "pesan": "Karya disetujui dan tayang."}
{"ok": false, "galat": {"kode": "validasi", "pesan": "…", "bidang": {"judul": ["…"]}}}
```

Kode galat: `token_tidak_sah` (401), `izin_token` / `tidak_berhak` (403), `aksi_tidak_ada` / `tidak_ditemukan` (404), `metode_salah` (405), `parameter_tidak_valid` / `validasi` / `ditolak` (422), batas permintaan (429).

Aksi "ubah_*" mengubah sebagian: isian yang tidak dikirim tetap. Daftar berhalaman memakai `halaman` dan menjawab `item`, `halaman`, `per_halaman`, `total`, `halaman_terakhir`.

Contoh:

```bash
TOKEN=kaip_xxx
curl -s https://domain-kamu/api/v1/ringkasan_panel -H "Authorization: Bearer $TOKEN"
curl -s "https://domain-kamu/api/v1/daftar_karya?status=menunggu" -H "Authorization: Bearer $TOKEN"
curl -s -X POST https://domain-kamu/api/v1/setujui_karya -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" -d '{"karya_id": 12}'
```

## MCP

Endpoint: `https://domain-kamu/mcp` (Streamable HTTP, header `Authorization: Bearer kaip_…`). Satu tool per aksi; tool yang terlihat mengikuti izin token. Tool baca bertanda `readOnlyHint`, tool hapus/batal/blokir bertanda `destructiveHint`.

Claude Code:

```bash
claude mcp add --transport http pwt-panel https://domain-kamu/mcp --header "Authorization: Bearer kaip_xxx"
```

Claude Desktop (`claude_desktop_config.json`, lewat `mcp-remote`):

```json
{
  "mcpServers": {
    "pwt-panel": {
      "command": "npx",
      "args": ["-y", "mcp-remote", "https://domain-kamu/mcp", "--header", "Authorization:${PWT_TOKEN}"],
      "env": {"PWT_TOKEN": "Bearer kaip_xxx"}
    }
  }
}
```

claude.ai (web, juga Claude Desktop/mobile lewat akun yang sama): **Settings › Connectors › Add custom connector**, isi nama bebas dan URL `https://domain-kamu/mcp`, lalu Continue/Connect. Browser membuka halaman persetujuan domain-kamu: login Google, centang izin (bawaan hanya Baca), pilih berlaku 30/90 hari, lalu **Izinkan**. Tidak perlu menyalin token.

### OAuth (untuk konektor)

Server OAuth 2.1 ringan di `App\Http\Controllers\OAuthController`:

- Penemuan: `401` dari `/mcp` membawa `WWW-Authenticate: … resource_metadata="https://domain-kamu/.well-known/oauth-protected-resource/mcp"`; metadata server di `/.well-known/oauth-authorization-server`.
- `POST /oauth/register`: pendaftaran klien dinamis (RFC 7591). Redirect URI wajib https (atau http ke localhost). Dibatasi 20/jam per IP.
- `GET /oauth/authorize`: pengurus login, lalu halaman persetujuan menampilkan nama aplikasi dan **alamat tujuan** (nama aplikasi tidak tepercaya). Wajib PKCE S256. Redirect URI asing tidak pernah dialihkan.
- `POST /oauth/token`: kode sekali pakai (10 menit, PKCE, redirect & klien harus cocok; pakai ulang = token dicabut). Token akses = baris token API biasa (berlaku 1 hari, tampil "OAuth" di halaman token dan bisa dicabut), refresh token berotasi selama masa sambungan. Izin disaring ulang sesuai peran setiap refresh.

## Menambah aksi

1. Tambah `new Aksi(...)` di `app/Api/Katalog.php`: aksi baca menulis datanya lewat `App\Api\Bentuk` (kolom eksplisit; data pribadi hanya bila `$k->bolehPribadi()`), aksi ubah menunjuk controller panel.
2. Untuk ubah sebagian, isi `isiAwal` dengan nilai tersimpan.
3. Tambah tes di `tests/Feature/ApiPanelTest.php`. Tes `test_semua_aksi_baca_jalan_untuk_superadmin` dan `test_setiap_aksi_katalog_punya_gate_dan_izin_yang_dikenal` menjaga katalog.

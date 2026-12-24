@extends('layouts.app')

@section('title', 'Kebijakan Privasi | '.$situs->nama_pendek)
@section('deskripsi', 'Data apa yang dikumpulkan '.$situs->nama_komunitas.', untuk apa, siapa yang bisa melihat, berapa lama disimpan, dan hak kamu atas datamu.')

{{-- DRAF: wajib ditinjau pengurus sebelum peluncuran. Versi = App\Support\Survei::VERSI_PRIVASI. --}}
@section('isi')
    <article class="relative isolate overflow-hidden pb-24 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <p class="label-mono">Versi {{ \App\Support\Survei::VERSI_PRIVASI }}</p>
            <h1 class="judul-bagian mt-3">Kebijakan privasi</h1>
            <div class="isi-teks mt-10">
                <p>{{ $situs->nama_komunitas }} ("komunitas") mengelola situs ini untuk menerima anggota, mengatur acara, dan berbagi karya. Halaman ini menjelaskan data pribadi yang kami proses sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>

                <h2>Data yang kami kumpulkan</h2>
                <ul>
                    <li><strong>Dari akun Google</strong> saat kamu masuk: nama, alamat email, dan foto profil.</li>
                    <li><strong>Dari survei profil</strong>: nomor WhatsApp, Instagram (opsional), domisili (provinsi, kabupaten/kota, kecamatan), rentang usia, profesi, minat dan level, tools yang pernah dipakai, harapan, preferensi meetup, serta kesediaan menjadi pemateri atau pengurus.</li>
                    <li><strong>Untuk anggota di bawah 18 tahun</strong>: nama orang tua/wali dan catatan persetujuannya.</li>
                    <li><strong>Saat ikut acara</strong>: pendaftaran, kehadiran, dan pembayaran (termasuk bukti transfer yang kamu unggah).</li>
                    <li><strong>Konten yang kamu kirim</strong>: karya dan tulisan blog.</li>
                </ul>

                <h2>Untuk apa data dipakai</h2>
                <ul>
                    <li>Menyusun tema meetup sesuai minat dan level anggota.</li>
                    <li>Mengirim info acara, tagihan, pengingat, dan sertifikat.</li>
                    <li>Mengirim pengumuman pengurus ke anggota lewat email. Kamu bisa berhenti menerima pengumuman untuk semua anggota lewat tautan di email itu atau di Profil &amp; privasi; email acara yang kamu ikuti, tagihan, dan sertifikat tetap dikirim.</li>
                    <li>Mencatat kehadiran dan menerbitkan sertifikat.</li>
                    <li>Mencocokkan pembayaran acara berbayar dan memproses refund.</li>
                </ul>
                <p>Kami tidak menjual data dan tidak membagikannya ke pihak lain untuk iklan.</p>

                @if ($situs->ga4_id)
                    <h2>Statistik kunjungan</h2>
                    <p>Situs ini memakai Google Analytics untuk menghitung kunjungan (halaman yang dibuka, perangkat, perkiraan lokasi kota). Data ini dikelola Google, tidak dihubungkan dengan akun anggota, dan tidak dipakai untuk iklan. Kamu bisa menolaknya dengan pemblokir pelacak di peramban.</p>
                @endif

                <h2>Siapa yang bisa melihat</h2>
                <ul>
                    <li><strong>Publik</strong>: profil di direktori anggota, jika tanda tampil menyala. Yang tampil: nama, foto, kabupaten/kota, profesi, bio, minat, dan level. Kecamatan perorangan hanya dilihat pengurus. Instagram hanya tampil jika kamu centang terpisah.</li>
                    <li><strong>Voting</strong>: pengurus dapat melihat siapa memilih apa, kecuali pada voting yang ditandai rahasia (sistem tidak menyimpan pilihan perorangan). Anggota lain hanya melihat jumlah suara. Saat akun dihapus, pilihanmu ikut dihapus; jumlah suara tetap.</li>
                    <li><strong>Pemeriksaan otomatis karya &amp; tulisan</strong>: sebelum tayang, isi karya/tulisan, fotonya, dan halaman tujuan tautannya diperiksa otomatis oleh sistem, Google Safe Browsing, dan layanan AI (Anthropic) untuk mencegah penipuan, judi, dan konten berbahaya. Yang dikirim hanya isi yang memang akan tayang publik, tanpa email atau nomor WhatsApp.</li>
                    <li><strong>Foto kegiatan</strong>: pengurus dapat memotret acara dan memasang fotonya di halaman acara yang terbuka untuk umum, jadi wajahmu bisa terlihat. Lokasi dan data kamera dihapus dari foto sebelum dipasang. Jika keberatan, hubungi pengurus dan foto itu akan dihapus permanen.</li>
                    <li><strong>Sebaran anggota</strong>: beranda menampilkan jumlah anggota per kabupaten/kota; dasbor anggota menampilkan jumlah per kecamatan. Hanya angka tanpa nama, dan kecamatan dengan kurang dari 3 anggota digabung.</li>
                    <li><strong>Pengurus</strong>: data profil lengkap, termasuk nomor WhatsApp, untuk keperluan acara.</li>
                    <li><strong>Admin</strong>: data pembayaran dan bukti transfer.</li>
                </ul>
                <p>Nomor WhatsApp, email, dan usia <strong>tidak pernah</strong> tampil di halaman publik. Profil anggota di bawah 18 tahun tidak pernah tampil di direktori. Anggota yang sudah mengisi survei Google Form komunitas sebelum situs ini ada ditampilkan di direktori (nama, profesi, domisili, minat) dan bisa menyembunyikannya kapan saja lewat Profil &amp; privasi. Setiap ekspor data oleh admin tercatat di log audit.</p>

                <h2>Berapa lama disimpan</h2>
                <ul>
                    <li>Data profil disimpan selama kamu menjadi anggota.</li>
                    <li>Bukti transfer dihapus otomatis {{ config('pembayaran.simpan_bukti_bulan') }} bulan setelah tagihan selesai.</li>
                    <li>Saat akun dihapus, data pribadi dihapus. Riwayat kehadiran dan pembayaran disimpan tanpa identitas untuk statistik dan pembukuan.</li>
                </ul>

                <h2>Hak kamu</h2>
                <ul>
                    <li>Melihat dan mengubah datamu kapan saja di halaman Profil.</li>
                    <li>Menarik persetujuan tampil di direktori kapan saja.</li>
                    <li>Menghapus akunmu sendiri dari halaman Profil.</li>
                    <li>Meminta salinan datamu atau mengajukan keberatan lewat kontak pengurus.</li>
                </ul>

                <h2>Kontak</h2>
                <p>Pertanyaan tentang data pribadi:
                    @if ($situs->email_kontak)
                        <a href="mailto:{{ $situs->email_kontak }}">{{ $situs->email_kontak }}</a>.
                    @else
                        hubungi pengurus lewat kanal resmi komunitas.
                    @endif
                </p>
            </div>
        </div>
    </article>
@endsection

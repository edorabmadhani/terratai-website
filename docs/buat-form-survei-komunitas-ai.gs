/**
 * Survei Minat & Level Anggota - Komunitas AI Purwokerto
 * Cara pakai:
 * 1. Buka https://script.google.com -> New project
 * 2. Hapus isi Code.gs, tempel seluruh script ini, Save
 * 3. Pilih fungsi "buatForm" -> klik Run -> izinkan akses (Allow)
 * 4. Buka menu Execution log: link form & spreadsheet jawaban muncul di sana
 */
function buatForm() {
  var KATEGORI = [
    '1. Produktivitas & Kerja Kantor',
    '2. Bisnis & UMKM',
    '3. Konten & Media Sosial',
    '4. Desain & Gambar AI',
    '5. Video & Audio AI',
    '6. Coding & Bikin Aplikasi',
    '7. Otomasi & AI Agent',
    '8. Pendidikan & Belajar',
    '9. Karier & Freelance',
    '10. Teknis & Riset AI',
    '11. Jaringan & Keamanan Siber',
    '12. Etika, Hukum & Dampak AI',
    '13. Kehidupan Sehari-hari'
  ];

  var form = FormApp.create('Survei Minat & Level Anggota - Komunitas AI Purwokerto');
  form.setDescription(
    'Halo! Survei ini untuk menyusun tema meetup dan program komunitas sesuai minat dan level kamu. ' +
    'Cuma butuh sekitar 3 menit. Terima kasih sudah ikut mengisi!'
  );
  form.setProgressBar(true);
  form.setConfirmationMessage('Terima kasih! Jawabanmu sudah tercatat. Sampai ketemu di meetup berikutnya.');

  // ===== BAGIAN 1: DATA DIRI =====
  form.addSectionHeaderItem().setTitle('Data Diri');

  form.addTextItem().setTitle('Nama lengkap').setRequired(true);

  var waValidation = FormApp.createTextValidation()
    .setHelpText('Format nomor WA belum benar. Contoh: 081234567890')
    .requireTextMatchesPattern('^(\\+62|62|0)8[0-9]{7,12}$')
    .build();
  form.addTextItem()
    .setTitle('Nomor WhatsApp')
    .setHelpText('Untuk info meetup. Contoh: 081234567890')
    .setValidation(waValidation)
    .setRequired(true);

  // Terima username (pakai/tanpa @) atau link profil instagram.com
  var igValidation = FormApp.createTextValidation()
    .setHelpText('Isi username atau link profil. Contoh: @namakamu atau instagram.com/namakamu')
    .requireTextMatchesPattern('^(@?[A-Za-z0-9._]{1,30}|(https?://)?(www\\.)?instagram\\.com/[A-Za-z0-9._]{1,30}/?(\\?.*)?)$')
    .build();
  form.addTextItem()
    .setTitle('Username / link Instagram')
    .setHelpText('Opsional. Contoh: @namakamu atau instagram.com/namakamu')
    .setValidation(igValidation);

  form.addMultipleChoiceItem()
    .setTitle('Domisili')
    .setChoiceValues(['Purwokerto', 'Banyumas (luar Purwokerto)', 'Purbalingga', 'Cilacap', 'Banjarnegara', 'Kebumen'])
    .showOtherOption(true)
    .setRequired(true);

  form.addMultipleChoiceItem()
    .setTitle('Usia')
    .setChoiceValues(['Di bawah 18', '18-24', '25-34', '35-44', '45 ke atas'])
    .setRequired(true);

  form.addMultipleChoiceItem()
    .setTitle('Profesi / kesibukan utama')
    .setChoiceValues([
      'Pelajar', 'Mahasiswa', 'Karyawan swasta', 'ASN / pegawai pemerintah',
      'Pelaku UMKM / pengusaha', 'Freelancer / kreator konten', 'Guru / dosen',
      'Developer / IT', 'Ibu rumah tangga'
    ])
    .showOtherOption(true)
    .setRequired(true);

  // ===== BAGIAN 2: MINAT & LEVEL =====
  form.addPageBreakItem()
    .setTitle('Minat & Level')
    .setHelpText(
      'Level:\n' +
      '- Pemula: baru coba atau belum pernah pakai AI\n' +
      '- Menengah: sudah rutin pakai, ingin lebih jago\n' +
      '- Lanjut: sudah bikin sesuatu, ngajar, atau paham teknisnya'
    );

  form.addGridItem()
    .setTitle('Seberapa tertarik dan di level mana kamu untuk tiap kategori?')
    .setHelpText('Pilih "Tidak minat" untuk kategori yang tidak kamu minati.')
    .setRows(KATEGORI)
    .setColumns(['Tidak minat', 'Pemula', 'Menengah', 'Lanjut'])
    .setRequired(true);

  var max3 = FormApp.createCheckboxValidation()
    .setHelpText('Pilih maksimal 3 kategori.')
    .requireSelectAtMost(3)
    .build();
  form.addCheckboxItem()
    .setTitle('Dari semua kategori, mana 3 yang PALING ingin kamu ikuti?')
    .setChoiceValues(KATEGORI)
    .setValidation(max3)
    .setRequired(true);

  form.addCheckboxItem()
    .setTitle('Tools AI yang sudah pernah kamu pakai')
    .setChoiceValues([
      'ChatGPT', 'Claude', 'Gemini', 'Meta AI (WA/IG)', 'Copilot',
      'Canva AI', 'Midjourney / generator gambar lain', 'CapCut AI',
      'Generator video AI', 'n8n / Make / Zapier', 'Belum pernah pakai'
    ])
    .showOtherOption(true);

  form.addParagraphTextItem()
    .setTitle('Ada topik AI lain yang ingin kamu pelajari?')
    .setHelpText('Opsional');

  form.addParagraphTextItem()
    .setTitle('Apa yang kamu harapkan dengan bergabung di komunitas ini?')
    .setRequired(true);

  // ===== BAGIAN 3: PREFERENSI MEETUP & KETERLIBATAN =====
  form.addPageBreakItem().setTitle('Preferensi Meetup & Keterlibatan');

  form.addMultipleChoiceItem()
    .setTitle('Format meetup yang kamu suka')
    .setChoiceValues(['Offline (tatap muka)', 'Online (Zoom/Meet)', 'Dua-duanya oke'])
    .setRequired(true);

  form.addCheckboxItem()
    .setTitle('Hari yang paling memungkinkan')
    .setChoiceValues(['Senin-Kamis', 'Jumat', 'Sabtu', 'Minggu'])
    .setRequired(true);

  form.addCheckboxItem()
    .setTitle('Waktu yang paling memungkinkan')
    .setChoiceValues(['Pagi (08.00-11.00)', 'Siang (13.00-15.00)', 'Sore (15.30-17.30)', 'Malam (19.00-21.00)'])
    .setRequired(true);

  form.addMultipleChoiceItem()
    .setTitle('Bersedia jadi pemateri atau mentor di komunitas?')
    .setChoiceValues(['Ya, bersedia', 'Mungkin, kalau topiknya pas', 'Belum dulu'])
    .setRequired(true);

  form.addTextItem()
    .setTitle('Kalau bersedia, topik apa yang bisa kamu bawakan?')
    .setHelpText('Opsional');

  form.addMultipleChoiceItem()
    .setTitle('Bersedia jadi pengurus komunitas?')
    .setChoiceValues(['Ya, bersedia', 'Mungkin, kalau tugasnya cocok', 'Belum dulu'])
    .setRequired(true);

  // ===== SPREADSHEET JAWABAN =====
  var ss = SpreadsheetApp.create('Jawaban Survei - Komunitas AI Purwokerto');
  form.setDestination(FormApp.DestinationType.SPREADSHEET, ss.getId());

  Logger.log('Link untuk dibagikan ke anggota: ' + form.getPublishedUrl());
  Logger.log('Link edit form: ' + form.getEditUrl());
  Logger.log('Spreadsheet jawaban: ' + ss.getUrl());
}

---
judul: Apa Itu LLM? Cara Kerja ChatGPT Dijelaskan Sederhana
ringkasan: Apa itu LLM atau model bahasa besar? Penjelasan sederhana tentang token, pelatihan, jendela konteks, halusinasi, dan kenapa ChatGPT terdengar pintar.
kategori: teknis-riset
ikon: brain
---
Setiap kali memakai ChatGPT, Gemini, atau Claude, kamu sebenarnya sedang berbicara dengan **LLM**, singkatan dari *large language model* atau model bahasa besar. Istilah ini sering muncul, tapi jarang dijelaskan dengan bahasa yang mudah dipahami.

Artikel ini menjelaskan apa itu LLM dan bagaimana cara kerjanya, tanpa rumus matematika. Memahami dasarnya akan membuatmu lebih pintar memakai AI, termasuk tahu kapan harus percaya dan kapan harus curiga.

## LLM dalam satu kalimat

LLM adalah program komputer yang sangat pandai **menebak kelanjutan teks**. Diberi rangkaian kata, ia memperkirakan kata berikutnya yang paling masuk akal, lalu kata berikutnya lagi, dan seterusnya, sampai terbentuk jawaban utuh.

Terdengar sederhana, tapi ketika kemampuan menebak ini dilatih dengan teks dalam jumlah luar biasa besar, hasilnya adalah sistem yang bisa menjelaskan konsep, menerjemahkan, menulis kode, dan berdiskusi.

## Token: satuan yang dibaca LLM

LLM tidak membaca huruf atau kata seperti manusia. Teks dipecah menjadi potongan kecil yang disebut **token**. Satu token bisa berupa satu kata utuh, potongan kata, atau tanda baca. Kata yang umum biasanya menjadi satu token, sementara kata yang jarang dipakai bisa terpecah menjadi beberapa token.

Token penting karena dua hal. Pertama, panjang percakapan yang bisa diingat LLM dihitung dalam token. Kedua, biaya layanan AI untuk pengembang biasanya dihitung per token.

## Bagaimana LLM dilatih?

Proses pelatihan LLM secara garis besar punya dua tahap:

1. **Pra-pelatihan.** Model diberi sangat banyak teks dari buku, situs web, dan sumber lain. Tugasnya menebak potongan teks yang disembunyikan. Setiap kali salah, model menyesuaikan miliaran angka internal yang disebut **parameter**. Setelah proses yang sangat panjang, model menangkap pola bahasa, fakta umum, dan cara bernalar sederhana.
2. **Penyetelan.** Model yang sudah pandai menebak teks kemudian dilatih agar menjadi asisten yang membantu: mengikuti instruksi, menjawab dengan sopan, dan menolak permintaan berbahaya. Tahap ini memakai contoh percakapan dan penilaian dari manusia.

Hasil akhirnya adalah model yang tidak menyimpan internet seperti perpustakaan, melainkan menyimpan **pola** yang dipelajari dari teks.

## Jendela konteks: ingatan jangka pendek

LLM punya batas berapa banyak teks yang bisa diperhatikan sekaligus, disebut **jendela konteks**. Di dalam jendela ini ada instruksi, riwayat percakapan, dan dokumen yang kamu tempel. Kalau percakapan terlalu panjang, bagian awal bisa terlupa atau kurang diperhatikan.

Karena itu, untuk topik baru sebaiknya mulai percakapan baru. Untuk dokumen panjang, sebutkan bagian mana yang penting.

## Kenapa LLM bisa salah dengan percaya diri?

LLM dirancang untuk menghasilkan teks yang **masuk akal**, bukan teks yang pasti **benar**. Kalau model tidak punya informasi yang tepat, ia tetap bisa menyusun jawaban yang terdengar meyakinkan. Fenomena ini disebut **halusinasi**. Contohnya kutipan yang tidak pernah diucapkan, angka statistik yang dikarang, atau referensi jurnal yang tidak ada.

Cara mengurangi halusinasi:

- Berikan sumber atau dokumen yang benar, lalu minta model menjawab hanya berdasarkan sumber itu.
- Minta model menyebutkan kalau ia tidak yakin.
- Periksa ulang fakta penting ke sumber tepercaya.

## RAG: memberi LLM "contekan" yang benar

Banyak aplikasi AI di perusahaan memakai teknik **RAG** (*retrieval-augmented generation*). Sebelum menjawab, sistem mencari dokumen yang relevan dari basis data, misalnya pedoman perusahaan atau katalog produk, lalu menyertakannya ke dalam jendela konteks. Model kemudian menjawab berdasarkan dokumen itu. Cara ini membuat jawaban lebih akurat dan bisa memakai data terbaru tanpa melatih ulang model.

## Apakah LLM benar-benar "mengerti"?

Ini pertanyaan yang masih diperdebatkan para peneliti. Yang jelas, LLM tidak punya pengalaman, perasaan, atau tujuan sendiri seperti manusia. Ia bekerja berdasarkan pola dalam data. Namun pola itu cukup kaya sehingga LLM bisa melakukan banyak tugas yang dulu dianggap butuh pemahaman manusia. Cara paling bijak adalah memperlakukannya sebagai alat yang kuat tapi tidak sempurna.

## Tanya jawab

### Apa beda LLM dengan chatbot?

LLM adalah "mesin" bahasanya. Chatbot seperti ChatGPT adalah aplikasi yang memakai LLM, ditambah antarmuka, fitur keamanan, dan alat tambahan seperti pencarian web.

### Apakah LLM terus belajar dari percakapan kita?

Model tidak belajar secara langsung saat percakapan berlangsung. Namun beberapa layanan bisa memakai data percakapan untuk melatih versi berikutnya, tergantung pengaturan privasi. Cek pengaturan akunmu.

### Kenapa jawaban LLM bisa berbeda untuk pertanyaan yang sama?

Saat memilih kata berikutnya, model memakai unsur acak dalam kadar tertentu agar jawabannya tidak monoton. Karena itu jawaban bisa bervariasi.

## Diskusi lebih dalam

Ingin membahas LLM lebih teknis, dari fine-tuning sampai menjalankan model di komputer sendiri? Pilih minat Teknis & Riset AI saat bergabung dengan Terratai, supaya pengurus tahu topik apa yang perlu dibuatkan acara. Cek jadwalnya di halaman [acara](/acara), dan [gabung gratis](/gabung).

// Interaksi situs. Semua konten tetap terbaca tanpa JavaScript; berkas ini hanya menambah perilaku.
document.documentElement.classList.add('js');

const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Google Analytics 4: dimuat hanya jika ID diisi di Pengaturan (<html data-ga4>). Tanpa skrip inline (CSP).
const ga4 = document.documentElement.dataset.ga4;
if (ga4 && /^G-[A-Z0-9]+$/.test(ga4)) {
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () {
        window.dataLayer.push(arguments);
    };
    window.gtag('js', new Date());
    window.gtag('config', ga4);
    const skrip = document.createElement('script');
    skrip.async = true;
    skrip.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ga4)}`;
    document.head.appendChild(skrip);
}

// Tema: terang bawaan untuk semua orang; tombol menyimpan pilihan di cookie "tema" (dibaca server untuk atribut
// data-tema di <html>, jadi tidak ada kedip warna saat halaman berikutnya dimuat). Kembali ke terang = cookie dihapus.
for (const tombol of document.querySelectorAll('[data-ganti-tema]')) {
    tombol.addEventListener('click', () => {
        const akar = document.documentElement;
        const gelap = akar.dataset.tema !== 'gelap';
        const aman = location.protocol === 'https:' ? '; Secure' : '';
        if (gelap) akar.dataset.tema = 'gelap';
        else delete akar.dataset.tema;
        document.cookie = `tema=${gelap ? 'gelap' : ''}; path=/; max-age=${gelap ? 31536000 : 0}; SameSite=Lax${aman}`;
        const skema = document.querySelector('meta[name="color-scheme"]');
        if (skema) skema.content = gelap ? 'dark' : 'light';
        const warna = document.querySelector('meta[name="theme-color"]');
        if (warna) warna.content = gelap ? warna.dataset.gelap : warna.dataset.terang;
    });
}

// Nav: kelas is-scrolled setelah gulir 40px (blur + garis bawah)
const nav = document.querySelector('[data-nav]');
if (nav) {
    const perbarui = () => nav.classList.toggle('is-scrolled', window.scrollY > 40);
    perbarui();
    window.addEventListener('scroll', perbarui, { passive: true });
}

// Menu <details> (HP, akun, Use Case): tutup setelah memilih tautan, klik di luar, atau Escape
const daftarMenu = document.querySelectorAll('[data-menu-hp]');
document.addEventListener('click', (e) => {
    for (const menu of daftarMenu) {
        if (!menu.contains(e.target) || e.target.closest('a')) menu.removeAttribute('open');
    }
});
document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    for (const menu of daftarMenu) {
        if (!menu.open) continue;
        const fokusDiDalam = menu.contains(document.activeElement);
        menu.removeAttribute('open');
        if (fokusDiDalam) menu.querySelector('summary').focus();
    }
});

// Reveal: .is-visible saat 15% elemen terlihat
const targetReveal = document.querySelectorAll('.reveal, .reveal-scale, .stagger-up');
if ('IntersectionObserver' in window && !kurangiGerak) {
    const pengamat = new IntersectionObserver(
        (entri) => {
            for (const e of entri) {
                if (e.isIntersecting) {
                    e.target.classList.add('is-visible');
                    pengamat.unobserve(e.target);
                }
            }
        },
        { threshold: 0.15 },
    );
    targetReveal.forEach((el) => pengamat.observe(el));
} else {
    targetReveal.forEach((el) => el.classList.add('is-visible'));
}

// Salin ke papan klip
// Label tombol berubah untuk mata; pengumuman pembaca layar lewat <span role="status"> DI LUAR tombol (isi tombol
// bersifat presentasional, live region di dalamnya sering tidak dibacakan). Klik berulang mengulang timer, tidak menumpuk.
for (const t of document.querySelectorAll('[data-salin]')) {
    const label = t.querySelector('[data-salin-label]');
    const labelAsli = label?.textContent ?? 'Salin';
    const status = document.createElement('span');
    status.className = 'sr-only';
    status.setAttribute('role', 'status');
    t.after(status);
    let timer;
    t.addEventListener('click', async () => {
        let pesan = 'Tersalin';
        try {
            await navigator.clipboard.writeText(t.dataset.salin);
        } catch (err) {
            console.error('Gagal menyalin', err);
            pesan = 'Gagal menyalin, salin manual';
        }
        clearTimeout(timer);
        if (label) label.textContent = pesan === 'Tersalin' ? 'Tersalin' : 'Salin manual';
        status.textContent = '';
        requestAnimationFrame(() => (status.textContent = pesan));
        timer = setTimeout(() => {
            if (label) label.textContent = labelAsli;
            status.textContent = '';
        }, 2000);
    });
}

// Bagikan lewat menu bawaan perangkat (HP). Tombol tersembunyi jika peramban tidak mendukung.
for (const t of document.querySelectorAll('[data-bagikan]')) {
    if (!navigator.share) continue;
    t.hidden = false;
    t.addEventListener('click', async () => {
        try {
            await navigator.share({ title: t.dataset.judul, text: t.dataset.teks, url: t.dataset.bagikan });
        } catch (err) {
            if (err.name !== 'AbortError') console.error('Gagal membagikan', err);
        }
    });
}

// Domisili bertingkat: provinsi → kabupaten/kota → kecamatan (data dari /wilayah/{induk}.json),
// plus kotak "Cari cepat" (/wilayah/cari.json) yang mengisi ketiga pilihan sekaligus.
for (const blok of document.querySelectorAll('[data-wilayah]')) {
    const pilih = (tingkat) => blok.querySelector(`[data-tingkat="${tingkat}"]`);
    const galat = blok.querySelector('[data-wilayah-galat]');
    const pengendali = new Map();
    const isi = async (select, induk, nilai = '') => {
        if (!select) return;
        pengendali.get(select)?.abort();
        select.replaceChildren(new Option(select.options[0]?.textContent ?? '', ''));
        if (!induk) return;
        const kendali = new AbortController();
        pengendali.set(select, kendali);
        select.disabled = true;
        try {
            const res = await fetch(`${blok.dataset.url}/${induk}.json`, { headers: { Accept: 'application/json' }, signal: kendali.signal });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            for (const w of await res.json()) select.add(new Option(w.nama, w.kode));
            if (nilai) select.value = nilai;
            galat?.classList.add('hidden');
        } catch (err) {
            if (err.name === 'AbortError') return;
            console.error('Gagal memuat wilayah', err);
            galat?.classList.remove('hidden');
        } finally {
            if (pengendali.get(select) === kendali) select.disabled = false;
        }
    };
    pilih('provinsi')?.addEventListener('change', (e) => {
        isi(pilih('kabupaten'), e.target.value);
        isi(pilih('kecamatan'), '');
    });
    pilih('kabupaten')?.addEventListener('change', (e) => isi(pilih('kecamatan'), e.target.value));

    const kotak = blok.querySelector('[data-wilayah-cari]');
    const masukan = blok.querySelector('[data-wilayah-masukan]');
    const daftar = blok.querySelector('[data-wilayah-hasil]');
    const status = blok.querySelector('[data-wilayah-status]');
    if (!kotak || !masukan || !daftar) continue;
    kotak.hidden = false;
    let hasil = [];
    let aktif = -1;
    let jeda;
    let kendaliCari;

    const tutup = () => {
        daftar.hidden = true;
        masukan.setAttribute('aria-expanded', 'false');
        masukan.removeAttribute('aria-activedescendant');
        aktif = -1;
    };
    const tandai = (i) => {
        aktif = i;
        [...daftar.querySelectorAll('[role="option"]')].forEach((li, j) => li.setAttribute('aria-selected', String(j === i)));
        const li = daftar.querySelector(`#saran-wilayah-${i}`);
        if (li) {
            masukan.setAttribute('aria-activedescendant', li.id);
            li.scrollIntoView({ block: 'nearest' });
        }
    };
    const terapkan = async (w) => {
        tutup();
        masukan.value = w.nama;
        const provinsi = w.kode.slice(0, 2);
        const kabupaten = w.kode.length >= 5 ? w.kode.slice(0, 5) : '';
        const kecamatan = w.kode.length === 8 ? w.kode : '';
        pilih('provinsi').value = provinsi;
        await isi(pilih('kabupaten'), provinsi, kabupaten);
        await isi(pilih('kecamatan'), kabupaten, kecamatan);
        if (status) status.textContent = `Dipilih: ${[w.nama, w.keterangan].filter(Boolean).join(', ')}`;
        (kabupaten ? pilih('kecamatan') : pilih('kabupaten'))?.focus();
    };
    const tampil = () => {
        const butir = hasil.map((w, i) => {
            const li = document.createElement('li');
            li.id = `saran-wilayah-${i}`;
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', 'false');
            li.className = 'saran';
            const nama = document.createElement('span');
            nama.className = 'saran-nama';
            nama.textContent = w.nama;
            const ket = document.createElement('span');
            ket.className = 'saran-ket';
            ket.textContent = [w.tingkat, w.keterangan].filter(Boolean).join(' · ');
            li.append(nama, ket);
            // mousedown (bukan click) agar masukan tidak kehilangan fokus lebih dulu
            li.addEventListener('mousedown', (e) => {
                e.preventDefault();
                terapkan(w);
            });
            return li;
        });
        if (butir.length === 0) {
            const kosong = document.createElement('li');
            kosong.className = 'saran saran--kosong';
            kosong.textContent = 'Tidak ditemukan. Coba nama kecamatan atau kabupaten/kota.';
            butir.push(kosong);
        }
        daftar.replaceChildren(...butir);
        daftar.hidden = false;
        masukan.setAttribute('aria-expanded', 'true');
        if (status) status.textContent = hasil.length ? `${hasil.length} saran. Gunakan panah atas/bawah.` : 'Tidak ditemukan.';
        tandai(hasil.length ? 0 : -1);
    };

    masukan.addEventListener('input', () => {
        clearTimeout(jeda);
        const kata = masukan.value.trim();
        if (kata.length < 2) {
            tutup();
            return;
        }
        jeda = setTimeout(async () => {
            kendaliCari?.abort();
            kendaliCari = new AbortController();
            try {
                const res = await fetch(`${blok.dataset.url}/cari.json?q=${encodeURIComponent(kata)}`, { headers: { Accept: 'application/json' }, signal: kendaliCari.signal });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                hasil = await res.json();
                tampil();
            } catch (err) {
                if (err.name !== 'AbortError') console.error('Gagal mencari wilayah', err);
            }
        }, 300);
    });
    masukan.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault(); // jangan mengirim form profil dari kotak cari
            if (!daftar.hidden && hasil[aktif]) terapkan(hasil[aktif]);
        } else if (e.key === 'ArrowDown' && hasil.length) {
            e.preventDefault();
            if (daftar.hidden) tampil();
            else tandai((aktif + 1) % hasil.length);
        } else if (e.key === 'ArrowUp' && hasil.length) {
            e.preventDefault();
            tandai((aktif - 1 + hasil.length) % hasil.length);
        } else if (e.key === 'Escape') {
            tutup();
        }
    });
    masukan.addEventListener('blur', tutup);
}

// Sebaran anggota: perbarui tiap 60 detik selama terlihat di layar & tab aktif; simpul/ubin yang bertambah berdenyut
for (const wadah of document.querySelectorAll('[data-sebaran]')) {
    let terlihat = false;
    const jumlah = () => new Map([...wadah.querySelectorAll('[data-kode]')].map((el) => [el.dataset.kode, Number(el.dataset.jumlah)]));
    const muat = async () => {
        if (!terlihat || document.hidden) return;
        try {
            const res = await fetch(wadah.dataset.url, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            if (data.versi !== wadah.dataset.versi) {
                const lama = jumlah();
                const isi = wadah.querySelector('[data-sebaran-isi]');
                if (isi) isi.outerHTML = data.html; // HTML dari server sendiri, sudah di-escape Blade
                wadah.dataset.versi = data.versi;
                for (const el of wadah.querySelectorAll('.gel-butir[data-kode]')) {
                    if (Number(el.dataset.jumlah) > (lama.get(el.dataset.kode) ?? 0)) {
                        el.classList.add('berdenyut');
                    }
                }
            }
            const waktu = wadah.querySelector('[data-sebaran-waktu]');
            if (waktu) waktu.textContent = data.waktu;
        } catch (err) {
            console.error('Gagal memperbarui sebaran', err);
        }
    };
    new IntersectionObserver(([e]) => {
        terlihat = e.isIntersecting;
    }).observe(wadah);
    setInterval(muat, 60000);
    document.addEventListener('visibilitychange', muat);
    wadah.addEventListener('click', (e) => {
        const butir = e.target.closest('[data-ket]');
        const ket = wadah.querySelector('[data-sebaran-ket]');
        if (butir && ket) ket.textContent = butir.dataset.ket;
    });
}

// Tombol cetak (kuitansi)
for (const t of document.querySelectorAll('[data-cetak]')) {
    t.addEventListener('click', () => window.print());
}

// Konfirmasi sebelum aksi penting (hapus, batal, blokir): <form data-konfirmasi="Yakin?">
document.addEventListener('submit', (e) => {
    const pesan = e.target.closest('form[data-konfirmasi]')?.dataset.konfirmasi;
    if (pesan && !window.confirm(pesan)) e.preventDefault();
});

// Pilih maksimal N: <div data-maks-pilih="3"> berisi checkbox
for (const grup of document.querySelectorAll('[data-maks-pilih]')) {
    const maks = Number(grup.dataset.maksPilih);
    const kotak = [...grup.querySelectorAll('input[type="checkbox"]')];
    const perbarui = () => {
        const penuh = kotak.filter((k) => k.checked).length >= maks;
        kotak.forEach((k) => (k.disabled = penuh && !k.checked));
    };
    kotak.forEach((k) => k.addEventListener('change', perbarui));
    perbarui();
}

// Pilihan jawaban voting: tambah/hapus baris dari <template data-opsi-templat> (tanpa JS: baris kosong cadangan dari server)
for (const daftar of document.querySelectorAll('[data-opsi-daftar]')) {
    const form = daftar.closest('form');
    const templat = form.querySelector('[data-opsi-templat]');
    const tambah = form.querySelector('[data-opsi-tambah]');
    form.querySelectorAll('[data-opsi-banyak-bidang]').forEach((el) => (el.hidden = false));
    let berikut = Math.max(-1, ...[...daftar.querySelectorAll('input[name$="[label]"]')].map((i) => Number(i.name.match(/\[(\d+)\]/)?.[1] ?? -1))) + 1;
    const perbarui = () => {
        const baris = daftar.querySelectorAll('[data-opsi-baris]');
        tambah.hidden = baris.length >= 20;
        baris.forEach((b) => (b.querySelector('[data-opsi-hapus]').hidden = baris.length <= 2));
    };
    tambah.addEventListener('click', () => {
        daftar.insertAdjacentHTML('beforeend', templat.innerHTML.replaceAll('__i__', String(berikut++)));
        perbarui();
        daftar.lastElementChild.querySelector('input[name$="[label]"]').focus();
    });
    // Pilih banyak gambar sekaligus: tiap gambar mengisi baris kosong (atau baris baru), nama berkas jadi label awal
    const banyak = form.querySelector('[data-opsi-banyak]');
    banyak?.addEventListener('change', () => {
        for (const berkas of banyak.files) {
            let baris = [...daftar.querySelectorAll('[data-opsi-baris]')].find(
                (b) => !b.querySelector('input[name$="[label]"]').value.trim() && !b.querySelector('input[type="file"]').files.length && b.querySelector('[data-pratinjau]').hidden,
            );
            if (!baris) {
                if (daftar.querySelectorAll('[data-opsi-baris]').length >= 20) {
                    window.alert('Maksimal 20 pilihan. Sebagian gambar tidak dimasukkan.');
                    break;
                }
                daftar.insertAdjacentHTML('beforeend', templat.innerHTML.replaceAll('__i__', String(berikut++)));
                baris = daftar.lastElementChild;
            }
            baris.querySelector('input[name$="[label]"]').value = berkas.name.replace(/\.\w+$/, '').replace(/[-_]+/g, ' ').trim().slice(0, 100);
            const input = baris.querySelector('input[type="file"]');
            const dt = new DataTransfer();
            dt.items.add(berkas);
            input.files = dt.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        banyak.value = '';
        perbarui();
    });
    daftar.addEventListener('click', (e) => {
        const hapus = e.target.closest('[data-opsi-hapus]');
        if (!hapus) return;
        hapus.closest('[data-opsi-baris]').remove();
        perbarui();
    });
    perbarui();
}

// Gambar di form biasa: <input type="file" data-kecilkan="1600"> diperkecil di peramban jadi JPEG (sisi terpanjang N px)
// agar beberapa gambar sekaligus muat dalam batas POST server (±8 MB). Pratinjau: <img data-pratinjau> dalam [data-gambar-bidang].
document.addEventListener('change', async (e) => {
    const input = e.target;
    if (!(input instanceof HTMLInputElement) || !input.matches('input[type="file"][data-kecilkan]') || !input.files?.[0]) return;
    const berkas = input.files[0];
    const pratinjau = input.closest('[data-gambar-bidang]')?.querySelector('[data-pratinjau]');
    if (pratinjau) {
        pratinjau.src = URL.createObjectURL(berkas);
        pratinjau.hidden = false;
    }
    const sisi = Number(input.dataset.kecilkan) || 1600;
    if (berkas.size < 300 * 1024 || !('createImageBitmap' in window) || !('DataTransfer' in window)) return;
    try {
        const gambar = await createImageBitmap(berkas, { imageOrientation: 'from-image' });
        const skala = Math.min(1, sisi / Math.max(gambar.width, gambar.height));
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.round(gambar.width * skala);
        kanvas.height = Math.round(gambar.height * skala);
        const ctx = kanvas.getContext('2d');
        // PNG (logo/poster transparan) → WebP agar transparansi tetap; lainnya → JPEG berlatar putih
        const transparan = berkas.type === 'image/png';
        if (!transparan) {
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, kanvas.width, kanvas.height);
        }
        ctx.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
        const blob = await new Promise((selesai) => kanvas.toBlob(selesai, transparan ? 'image/webp' : 'image/jpeg', 0.86));
        // Peramban tanpa encoder WebP mengembalikan PNG: kirim berkas aslinya saja
        if (!blob || blob.size >= berkas.size || !['image/webp', 'image/jpeg'].includes(blob.type)) return;
        const dt = new DataTransfer();
        const ekstensi = blob.type === 'image/webp' ? '.webp' : '.jpg';
        dt.items.add(new File([blob], berkas.name.replace(/\.\w+$/, '') + ekstensi, { type: blob.type }));
        input.files = dt.files;
    } catch {
        // Bukan gambar yang bisa dibaca peramban: biarkan server yang menolak dengan pesan jelas
    }
});

// Cegah form unggah melebihi batas POST server: <form data-batas-kirim="KB">
document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-batas-kirim]');
    if (!form || e.defaultPrevented) return;
    const total = [...form.querySelectorAll('input[type="file"]')].reduce((n, i) => n + [...(i.files ?? [])].reduce((m, f) => m + f.size, 0), 0);
    if (total > Number(form.dataset.batasKirim) * 1024) {
        e.preventDefault();
        window.alert('Total gambar terlalu besar untuk sekali simpan. Kurangi atau perkecil beberapa gambar, lalu simpan lagi.');
    }
});

// Survei minat: pilihan level hanya tampil untuk kategori yang dicentang (tanpa JS selalu tampil; server mengabaikannya)
for (const baris of document.querySelectorAll('[data-minat-baris]')) {
    const centang = baris.querySelector('input[type="checkbox"]');
    const level = baris.querySelector('[data-minat-level]');
    const perbarui = () => (level.hidden = !centang.checked);
    centang.addEventListener('change', perbarui);
    perbarui();
}

// Tampil jika: <div data-tampil-jika="rentang_usia=Di bawah 18"> (tanpa JS selalu tampil)
for (const blok of document.querySelectorAll('[data-tampil-jika]')) {
    const [nama, nilai] = blok.dataset.tampilJika.split('=');
    const form = blok.closest('form');
    const perbarui = () => {
        const pilihan = form?.querySelector(`[name="${nama}"]:checked`) ?? form?.querySelector(`select[name="${nama}"]`);
        blok.hidden = (pilihan?.value ?? '') !== nilai;
    };
    form?.addEventListener('change', perbarui);
    perbarui();
}

// Foto kegiatan (admin): pilih, seret, atau tempel gambar yang disalin dari browser (Ctrl+V / tombol Tempel).
// Diunggah SATU per permintaan (batas POST server ±8 MB); foto terlalu besar atau PNG hasil salin diperkecil
// jadi JPEG dulu di peramban. Tanpa JavaScript, form biasa tetap jalan.
for (const form of document.querySelectorAll('[data-unggah-foto]')) {
    const input = form.querySelector('input[type="file"]');
    const zona = form.querySelector('[data-zona-foto]');
    const daftar = form.querySelector('[data-antrean]');
    const tombolTempel = form.querySelector('[data-tempel]');
    const token = form.querySelector('input[name="_token"]').value;
    const maksByte = Number(form.dataset.maksKb) * 1024;
    const antrean = [];
    let jalan = false;
    let berhasil = 0;

    form.querySelector('[data-tanpa-js]')?.remove();

    const baris = (nama, status, galat = false) => {
        const li = document.createElement('li');
        li.className = galat ? 'text-red-200' : 'text-white/70';
        li.textContent = `${nama}: ${status}`;
        daftar.appendChild(li);
        return (s, g = false) => {
            li.textContent = `${nama}: ${s}`;
            li.className = g ? 'text-red-200' : 'text-white/70';
        };
    };

    // Sisi terpanjang 2400 px, JPEG 0,88: muat di bawah batas server dan tetap tajam setelah server memperkecil ke 1600 px
    const kecilkan = async (berkas) => {
        const perlu = berkas.size > maksByte * 0.9 || (berkas.type === 'image/png' && berkas.size > 1024 * 1024);
        if (!perlu || !('createImageBitmap' in window)) return berkas;
        const gambar = await createImageBitmap(berkas, { imageOrientation: 'from-image' });
        const skala = Math.min(1, 2400 / Math.max(gambar.width, gambar.height));
        const kanvasFoto = document.createElement('canvas');
        kanvasFoto.width = Math.round(gambar.width * skala);
        kanvasFoto.height = Math.round(gambar.height * skala);
        const ctx = kanvasFoto.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, kanvasFoto.width, kanvasFoto.height);
        ctx.drawImage(gambar, 0, 0, kanvasFoto.width, kanvasFoto.height);
        const blob = await new Promise((selesai) => kanvasFoto.toBlob(selesai, 'image/jpeg', 0.88));
        return blob ? new File([blob], berkas.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : berkas;
    };

    const kirim = async (berkas) => {
        const data = new FormData();
        data.append('_token', token);
        data.append('foto[]', berkas, berkas.name);
        const res = await fetch(form.action, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (res.ok) return;
        const json = await res.json().catch(() => ({}));
        const pesan = {
            413: 'berkas terlalu besar',
            419: 'sesi habis, muat ulang halaman',
            429: 'terlalu banyak unggahan, tunggu sebentar',
        }[res.status];
        throw new Error(pesan ?? json.message ?? 'gagal mengunggah');
    };

    const proses = async () => {
        if (jalan) return;
        jalan = true;
        while (antrean.length) {
            const { berkas, ubah } = antrean.shift();
            try {
                ubah('memperkecil…');
                const siap = await kecilkan(berkas);
                ubah('mengunggah…');
                await kirim(siap);
                ubah('selesai ✓');
                berhasil++;
            } catch (galat) {
                ubah(galat.message || 'gagal', true);
            }
        }
        jalan = false;
        if (berhasil > 0) {
            baris('Galeri', 'memuat ulang…');
            window.location.reload();
        }
    };

    const tambah = (berkasBaru) => {
        for (const [i, berkas] of [...berkasBaru].entries()) {
            const nama = berkas.name && berkas.name !== 'image.png' ? berkas.name : `Gambar tempelan ${i + 1}`;
            if (!/^image\/(jpeg|png|webp)$/.test(berkas.type)) {
                baris(nama, 'dilewati, bukan JPG/PNG/WebP', true);
                continue;
            }
            antrean.push({ berkas, ubah: baris(nama, 'menunggu') });
        }
        proses();
    };

    input.addEventListener('change', () => {
        tambah(input.files);
        input.value = '';
    });
    form.addEventListener('submit', (e) => e.preventDefault());

    for (const jenis of ['dragenter', 'dragover']) {
        zona.addEventListener(jenis, (e) => {
            e.preventDefault();
            zona.classList.add('border-merek/60');
        });
    }
    zona.addEventListener('dragleave', () => zona.classList.remove('border-merek/60'));
    zona.addEventListener('drop', (e) => {
        e.preventDefault();
        zona.classList.remove('border-merek/60');
        tambah(e.dataTransfer.files);
    });

    // Ctrl+V / ⌘V di mana saja di halaman ini
    document.addEventListener('paste', (e) => {
        const gambar = [...(e.clipboardData?.files ?? [])].filter((f) => f.type.startsWith('image/'));
        if (gambar.length) {
            e.preventDefault();
            tambah(gambar);
        } else if (e.clipboardData?.types.includes('text/html') || e.clipboardData?.types.includes('text/plain')) {
            baris('Tempel', 'clipboard tidak berisi gambar. Klik kanan gambar → "Salin gambar", bukan "Salin alamat gambar".', true);
        }
    });

    // Tombol Tempel (HP/tablet tanpa keyboard): Clipboard API, hanya di HTTPS & peramban yang mendukung
    if (tombolTempel && navigator.clipboard?.read) {
        tombolTempel.classList.remove('hidden');
        tombolTempel.addEventListener('click', async () => {
            try {
                const gambar = [];
                for (const item of await navigator.clipboard.read()) {
                    const tipe = item.types.find((t) => t.startsWith('image/'));
                    if (tipe) gambar.push(new File([await item.getType(tipe)], 'image.png', { type: tipe }));
                }
                if (gambar.length) tambah(gambar);
                else baris('Tempel', 'clipboard tidak berisi gambar. Salin gambarnya dulu.', true);
            } catch {
                baris('Tempel', 'izin membaca clipboard ditolak. Pakai Ctrl+V atau pilih berkas.', true);
            }
        });
    }
}

// Pratinjau halaman 1 PDF karya lomba, dibuat di peramban dengan pdf.js (dimuat hanya saat ada PDF dipilih). Server tidak
// pernah mengurai PDF; gambar ini dicek ulang PemrosesFoto. Gagal/lebih dari 15 detik = unggah tanpa pratinjau.
const buatPratinjauPdf = async (berkas) => {
    const kerja = async () => {
        const [pdfjs, { default: urlWorker }] = await Promise.all([import('pdfjs-dist'), import('pdfjs-dist/build/pdf.worker.min.mjs?url')]);
        pdfjs.GlobalWorkerOptions.workerSrc = urlWorker;
        const tugas = pdfjs.getDocument({ data: new Uint8Array(await berkas.arrayBuffer()), isEvalSupported: false });
        try {
            const dok = await tugas.promise;
            const halaman = await dok.getPage(1);
            const dasar = halaman.getViewport({ scale: 1 });
            const viewport = halaman.getViewport({ scale: Math.min(4, 1600 / Math.max(dasar.width, dasar.height)) });
            const kanvas = document.createElement('canvas');
            kanvas.width = Math.floor(viewport.width);
            kanvas.height = Math.floor(viewport.height);
            const ctx = kanvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, kanvas.width, kanvas.height);
            await halaman.render({ canvas: kanvas, canvasContext: ctx, viewport }).promise;
            return await new Promise((selesai) => kanvas.toBlob(selesai, 'image/webp', 0.88));
        } finally {
            tugas.destroy();
        }
    };
    const batas = new Promise((selesai) => setTimeout(() => selesai(null), 15000));
    return Promise.race([kerja(), batas]).catch((galat) => {
        console.warn('Pratinjau PDF tidak dibuat:', galat);
        return null;
    });
};

// Kiriman lomba: <form data-unggah-lomba> berisi input file multiple. Berkas dikirim SATU per permintaan (batas POST server)
// dan TIDAK diperkecil (juri butuh berkas asli). Satu berkas gagal tidak membatalkan yang lain. Tanpa JS, form biasa tetap jalan.
for (const form of document.querySelectorAll('[data-unggah-lomba]')) {
    const input = form.querySelector('input[type="file"]');
    const daftar = form.querySelector('[data-antrean]');
    form.querySelector('[data-tanpa-js]')?.remove();

    const baris = (nama) => {
        const li = document.createElement('li');
        daftar.appendChild(li);
        return (status, galat = false) => {
            li.textContent = `${nama}: ${status}`;
            li.className = galat ? 'text-red-200' : 'text-white/70';
        };
    };

    const kirim = async (berkas) => {
        const data = new FormData(form);
        data.delete('berkas');
        data.append('berkas', berkas, berkas.name);
        if (/\.pdf$/i.test(berkas.name)) {
            const pratinjau = await buatPratinjauPdf(berkas);
            if (pratinjau) data.append('pratinjau', pratinjau, pratinjau.type === 'image/webp' ? 'halaman-1.webp' : 'halaman-1.png');
        }
        const res = await fetch(form.action, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (res.ok) return;
        const json = await res.json().catch(() => ({}));
        const pesan = { 401: 'sesi habis, muat ulang halaman', 413: 'berkas terlalu besar', 419: 'sesi habis, muat ulang halaman', 429: 'terlalu banyak unggahan, tunggu sebentar' }[res.status];
        throw new Error(pesan ?? json.errors?.berkas?.[0] ?? json.errors?.jenis?.[0] ?? json.message ?? 'gagal mengunggah');
    };

    // Filosofi yang sudah diketik tapi belum disimpan ikut disimpan sebelum halaman dimuat ulang (agar tidak hilang)
    const simpanFilosofi = async () => {
        const formFilosofi = document.querySelector('[data-filosofi-lomba]');
        const isian = formFilosofi?.querySelector('textarea[name="filosofi"]');
        if (!isian || isian.disabled || isian.value === isian.defaultValue) return true;
        const res = await fetch(formFilosofi.action, {
            method: 'POST',
            body: new FormData(formFilosofi),
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        }).catch(() => null);
        return Boolean(res?.ok);
    };

    input.addEventListener('change', async () => {
        const berkasDipilih = [...input.files];
        input.value = '';
        input.disabled = true;
        let berhasil = 0;
        const antrean = berkasDipilih.map((berkas) => ({ berkas, ubah: baris(berkas.name) }));
        antrean.forEach(({ ubah }) => ubah('menunggu'));
        for (const { berkas, ubah } of antrean) {
            try {
                ubah('mengunggah…');
                await kirim(berkas);
                ubah('selesai ✓');
                berhasil++;
            } catch (galat) {
                ubah(galat.message || 'gagal', true);
            }
        }
        input.disabled = false;
        // Muat ulang hanya bila semua berhasil; kalau ada yang gagal, biarkan pesannya terbaca (tautan muat ulang manual)
        if (berhasil > 0 && berhasil === antrean.length) {
            if (await simpanFilosofi()) {
                window.location.reload();
            } else {
                const li = document.createElement('li');
                li.className = 'text-amber-200';
                li.textContent = 'Berkas terunggah, tetapi filosofi belum tersimpan. Periksa isinya lalu klik "Simpan filosofi".';
                daftar.appendChild(li);
            }
        } else if (berhasil > 0) {
            const li = document.createElement('li');
            const a = document.createElement('a');
            a.href = window.location.href;
            a.className = 'text-merek underline';
            a.textContent = 'Muat ulang untuk melihat berkas yang berhasil';
            li.appendChild(a);
            daftar.appendChild(li);
        }
    });
    form.addEventListener('submit', (e) => e.preventDefault());
}

// Lightbox galeri: <ul data-galeri> + <dialog data-lightbox> (partials/lightbox). Panah/geser untuk pindah, Esc menutup.
// Bila galeri berisi tautan lain (mis. nama anggota), tandai tautan fotonya dengan data-foto="keterangan".
for (const galeri of document.querySelectorAll('[data-galeri]')) {
    const dialog = galeri.parentElement.querySelector('[data-lightbox]');
    if (!dialog?.showModal) continue;
    const bertanda = galeri.querySelectorAll('a[data-foto]');
    const tautan = [...(bertanda.length ? bertanda : galeri.querySelectorAll('a[href]'))];
    if (!tautan.length) continue;
    const gambar = dialog.querySelector('[data-lightbox-gambar]');
    const hitung = dialog.querySelector('[data-lightbox-hitung]');
    const geser = dialog.querySelectorAll('[data-lightbox-geser]');
    let aktif = 0;

    const tampil = (i) => {
        aktif = (i + tautan.length) % tautan.length;
        const a = tautan[aktif];
        gambar.src = a.href;
        gambar.alt = a.querySelector('img')?.alt || a.dataset.foto || '';
        hitung.textContent = [a.dataset.foto, tautan.length > 1 ? `${aktif + 1} / ${tautan.length}` : ''].filter(Boolean).join(' · ');
        // Muat foto berikutnya lebih dulu agar pindah terasa instan
        if (tautan.length > 1) new Image().src = tautan[(aktif + 1) % tautan.length].href;
    };
    geser.forEach((t) => {
        t.hidden = tautan.length < 2;
        t.addEventListener('click', () => tampil(aktif + Number(t.dataset.lightboxGeser)));
    });

    tautan.forEach((a, i) =>
        a.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey) return; // tetap bisa buka di tab baru
            e.preventDefault();
            tampil(i);
            dialog.showModal();
            document.documentElement.classList.add('overflow-hidden');
        }),
    );
    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('overflow-hidden');
        gambar.removeAttribute('src');
        tautan[aktif]?.focus();
    });
    dialog.querySelector('[data-lightbox-tutup]').addEventListener('click', () => dialog.close());
    // Klik area gelap di luar foto menutup
    dialog.addEventListener('click', (e) => {
        if (e.target === dialog || e.target.hasAttribute('data-lightbox-latar')) dialog.close();
    });
    dialog.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') tampil(aktif + 1);
        if (e.key === 'ArrowLeft') tampil(aktif - 1);
    });
    let mulaiX = null;
    dialog.addEventListener('touchstart', (e) => (mulaiX = e.touches[0].clientX), { passive: true });
    dialog.addEventListener('touchend', (e) => {
        if (mulaiX === null || tautan.length < 2) return;
        const dx = e.changedTouches[0].clientX - mulaiX;
        if (Math.abs(dx) > 50) tampil(aktif + (dx < 0 ? 1 : -1));
        mulaiX = null;
    });
}

// Penampil PDF lomba: <a data-buka-pdf="judul"> + <dialog data-penampil-pdf> (partials/penampil-pdf). Hanya di layar lebar
// dengan penunjuk presisi; di HP tautan dibiarkan membuka tab baru (penampil PDF di iframe tidak jalan di Android).
for (const dialog of document.querySelectorAll('[data-penampil-pdf]')) {
    if (!dialog.showModal) continue;
    const bingkai = dialog.querySelector('[data-penampil-pdf-bingkai]');
    const judul = dialog.querySelector('[data-penampil-pdf-judul]');
    const tab = dialog.querySelector('[data-penampil-pdf-tab]');
    const layarLebar = window.matchMedia('(min-width: 768px) and (pointer: fine)');
    let asal = null;

    for (const a of document.querySelectorAll('a[data-buka-pdf]')) {
        a.addEventListener('click', (e) => {
            if (!layarLebar.matches || e.metaKey || e.ctrlKey || e.shiftKey) return;
            e.preventDefault();
            asal = a;
            bingkai.src = a.href;
            judul.textContent = a.dataset.bukaPdf || '';
            tab.href = a.href;
            dialog.showModal();
            document.documentElement.classList.add('overflow-hidden');
        });
    }
    dialog.querySelector('[data-penampil-pdf-tutup]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('overflow-hidden');
        bingkai.removeAttribute('src');
        asal?.focus();
    });
}

<?php

use Illuminate\Support\Facades\Schedule;

// Butuh cron `* * * * * php artisan schedule:run` di server (wajib untuk kedaluwarsa tagihan & daftar tunggu).
Schedule::command('komunitas:tugas tagihan')->everyMinute()->withoutOverlapping();
Schedule::command('komunitas:tugas pengingat')->hourly()->withoutOverlapping();
Schedule::command('komunitas:tugas bukti')->dailyAt('03:15');
Schedule::command('komunitas:cadangan')->dailyAt('02:30');
// IndexNow (Bing dkk.) hanya dari produksi, agar situs lokal/uji tidak ikut dilaporkan
Schedule::command('seo:indexnow')->hourlyAt(7)->environments(['production'])->withoutOverlapping();
// Email gagal karena SMTP (batas harian StackCP) dikirim ulang tiap jam selama 72 jam; catatan gagal > 7 hari dibuang
Schedule::command('email:kirim-ulang')->hourlyAt(20)->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->dailyAt('04:10');
// Kirim email antrean tanpa daemon (cocok untuk shared hosting)
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
// Cadangan pencabutan kunci PWT AI (akun dihapus/diblokir saat Token Manager tidak bisa dihubungi)
// Periode kepengurusan selesai: peran pengurus tanpa jabatan berlaku kembali menjadi anggota
Schedule::command('kepengurusan:sinkron')->dailyAt('00:20')->withoutOverlapping();
Schedule::command('pwt-ai:cocokkan')->dailyAt('03:30')->withoutOverlapping();
// Jaring pengaman deploy: naikkan situs bila scripts/deploy/server.sh mati di tengah mode perawatan
Schedule::command('deploy:jaga')->everyMinute()->evenInMaintenanceMode();

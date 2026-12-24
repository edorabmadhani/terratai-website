// Menyalin ikon yang dipakai situs dari npm ke resources/ikon/ (ikut di-deploy, node_modules tidak).
// Menambah ikon: tambah nama di daftar, jalankan `node scripts/salin-ikon.mjs`, lalu pakai <x-ikon nama="…" />.
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';

const LUCIDE = [
    'activity', 'arrow-right', 'award', 'badge-check', 'book-open', 'bot', 'box', 'brain', 'briefcase',
    'building-2', 'calendar', 'calendar-days', 'check', 'chevron-down', 'chevron-right', 'circle-check',
    'clapperboard', 'clock', 'code', 'coffee', 'container', 'copy', 'cpu', 'database', 'eye', 'file-text',
    'git-branch', 'git-merge', 'globe', 'graduation-cap', 'hand-heart', 'handshake', 'heart', 'image', 'key',
    'laptop', 'layers', 'link', 'lock', 'log-in', 'log-out', 'mail', 'map', 'map-pin', 'megaphone', 'menu',
    'message-circle', 'mic', 'monitor-play', 'network', 'image-up', 'search', 'newspaper', 'palette', 'pen-tool', 'presentation', 'rocket',
    'rotate-ccw', 'scale', 'school', 'share-2', 'shield', 'shield-check', 'sparkles', 'store', 'sun', 'moon', 'terminal', 'ticket',
    'upload', 'user-plus', 'users', 'maximize-2', 'plus', 'trash-2', 'trophy', 'users-round', 'video', 'vote', 'wallet', 'wand-sparkles', 'workflow', 'x', 'zap',
];

// Logo merek hanya untuk tautan ke akun komunitas sendiri dan tombol bagikan ke platform itu.
// [nama di situs, nama berkas simple-icons] jika berbeda (logo X → logo-x, karena 'x' sudah dipakai ikon tutup).
const MEREK = ['discord', 'facebook', 'instagram', 'telegram', 'threads', 'tiktok', 'whatsapp', 'youtube', ['logo-x', 'x']];

function isi(svg) {
    return svg
        .replace(/<!--[\s\S]*?-->/g, '')
        .replace(/^[\s\S]*?<svg[^>]*>/, '')
        .replace(/<\/svg>\s*$/, '')
        .replace(/<title>[\s\S]*?<\/title>/, '')
        .replace(/\s*\n\s*/g, '')
        .trim();
}

for (const [folder, daftar, sumber] of [
    ['lucide', LUCIDE, (n) => `node_modules/lucide-static/icons/${n}.svg`],
    ['merek', MEREK, (n) => `node_modules/simple-icons/icons/${n}.svg`],
]) {
    mkdirSync(`resources/ikon/${folder}`, { recursive: true });
    for (const butir of daftar) {
        const [nama, asal] = Array.isArray(butir) ? butir : [butir, butir];
        writeFileSync(`resources/ikon/${folder}/${nama}.svg`, isi(readFileSync(sumber(asal), 'utf8')) + '\n');
    }
    console.log(`${folder}: ${daftar.length} ikon`);
}

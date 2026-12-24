<?php

namespace App\Support;

/** Tautan menu utama, menu anggota, dan menu admin. */
class Navigasi
{
    /** Butir ber-`anak` tampil sebagai submenu. @return list<array{label: string, url?: string, anak?: list<array{label: string, url: string, ket: string}>}> */
    public static function utama(): array
    {
        return [
            ['label' => 'Acara', 'url' => route('acara.index')],
            ['label' => 'Program', 'url' => route('program.index')],
            ['label' => 'Use Case', 'anak' => UseCase::menu()],
            ['label' => 'Chapter', 'url' => route('chapter')],
            ['label' => 'Karya', 'url' => route('karya.index')],
            ['label' => 'Blog', 'url' => route('blog.index')],
        ];
    }

    /** @return list<array{label: string, rute: string, ikon: string}> */
    public static function saya(): array
    {
        return [
            ['label' => 'Dasbor', 'rute' => 'saya.dasbor', 'ikon' => 'layers'],
            ['label' => 'Profil & privasi', 'rute' => 'saya.profil', 'ikon' => 'users'],
            ['label' => 'Karya saya', 'rute' => 'saya.karya.index', 'ikon' => 'rocket'],
            ['label' => 'Tulisan saya', 'rute' => 'saya.tulisan.index', 'ikon' => 'pen-tool'],
            ['label' => 'Voting', 'rute' => 'saya.voting.index', 'ikon' => 'vote'],
            ...(auth()->user()?->terlibatKepengurusan() ? [['label' => 'Kepengurusan', 'rute' => 'saya.kepengurusan.index', 'ikon' => 'users']] : []),
        ];
    }

    /** @return list<array{label: string, rute: string, ikon: string, hak: string}> */
    public static function admin(): array
    {
        return [
            ['label' => 'Ringkasan', 'rute' => 'admin.dasbor', 'ikon' => 'activity', 'hak' => 'akses-admin'],
            ['label' => 'Panduan', 'rute' => 'admin.panduan', 'ikon' => 'book-open', 'hak' => 'akses-admin'],
            ['label' => 'Acara & peserta', 'rute' => 'admin.acara.index', 'ikon' => 'calendar-days', 'hak' => 'kelola-acara'],
            ['label' => 'Program', 'rute' => 'admin.program.index', 'ikon' => 'graduation-cap', 'hak' => 'kelola-acara'],
            ['label' => 'Pembayaran', 'rute' => 'admin.pembayaran.index', 'ikon' => 'wallet', 'hak' => 'kelola-pembayaran'],
            ['label' => 'Minat anggota', 'rute' => 'admin.minat', 'ikon' => 'zap', 'hak' => 'lihat-ringkasan'],
            ['label' => 'Peta minat', 'rute' => 'admin.peta-minat', 'ikon' => 'users-round', 'hak' => 'lihat-peta-minat'],
            ['label' => 'Anggota', 'rute' => 'admin.anggota.index', 'ikon' => 'users-round', 'hak' => 'lihat-data-pribadi'],
            ['label' => 'Moderasi karya', 'rute' => 'admin.karya.index', 'ikon' => 'rocket', 'hak' => 'kelola-konten'],
            ['label' => 'Blog', 'rute' => 'admin.blog.index', 'ikon' => 'newspaper', 'hak' => 'kelola-konten'],
            ['label' => 'Voting', 'rute' => 'admin.voting.index', 'ikon' => 'vote', 'hak' => 'kelola-voting'],
            ['label' => 'Lomba', 'rute' => 'admin.lomba.index', 'ikon' => 'trophy', 'hak' => 'kelola-lomba'],
            ['label' => 'Kepengurusan', 'rute' => 'admin.kepengurusan.index', 'ikon' => 'users', 'hak' => 'kelola-kepengurusan'],
            ['label' => 'Chapter', 'rute' => 'admin.chapter.index', 'ikon' => 'map-pin', 'hak' => 'kelola-kepengurusan'],
            ['label' => 'Kemitraan', 'rute' => 'admin.kemitraan.index', 'ikon' => 'handshake', 'hak' => 'kelola-kemitraan'],
            ['label' => 'Kirim email', 'rute' => 'admin.email.index', 'ikon' => 'mail', 'hak' => 'akses-email'],
            ['label' => 'Moderasi AI', 'rute' => 'admin.moderasi', 'ikon' => 'shield', 'hak' => 'kelola-pengaturan'],
            ['label' => 'Pengaturan', 'rute' => 'admin.pengaturan', 'ikon' => 'key', 'hak' => 'kelola-pengaturan'],
            ['label' => 'Token API & MCP', 'rute' => 'admin.token-api.index', 'ikon' => 'key', 'hak' => 'akses-admin'],
            ['label' => 'Log audit', 'rute' => 'admin.audit', 'ikon' => 'shield-check', 'hak' => 'lihat-audit'],
        ];
    }
}

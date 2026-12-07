<?php

namespace App\Support;

use App\Models\Registration;

/**
 * Penyusun pesan & tautan WhatsApp untuk panitia SPMB.
 *
 * Dipakai dua tempat: tombol lama "Kirim Akses Login" (langsung ke wa.me) dan
 * popup "Kirim pesan WhatsApp" di panel yang menampilkan nomor tujuan + isi
 * pesan lebih dulu supaya panitia bisa membetulkan nomor/teks sebelum kirim.
 */
class PesanWa
{
    /** Nomor jadi digit saja, awalan 08/8/+62 → 62… (kosong bila tak ada digit). */
    public static function normalisasi(?string $nomor): string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor);

        if ($angka === '') {
            return '';
        }

        // 6208xx (salah ketik umum) → 628xx
        if (str_starts_with($angka, '620')) {
            $angka = '62'.substr($angka, 3);
        }

        if (str_starts_with($angka, '0')) {
            return '62'.substr($angka, 1);
        }

        if (str_starts_with($angka, '62')) {
            return $angka;
        }

        if (str_starts_with($angka, '8')) {
            return '62'.$angka;
        }

        return $angka;
    }

    /** Valid untuk wa.me: 62 diikuti 8–13 digit (total 10–15 angka). */
    public static function valid(?string $nomor): bool
    {
        return (bool) preg_match('/^62\d{8,13}$/', self::normalisasi($nomor));
    }

    /** Tautan wa.me dengan pesan ter-encode. */
    public static function tautan(string $nomor, string $pesan): string
    {
        return 'https://wa.me/'.self::normalisasi($nomor).'?text='.rawurlencode($pesan);
    }

    /**
     * Pesan siap kirim berisi akses Area Pendaftar (kode akun + kata sandi).
     * Kata sandi = nomor WhatsApp yang didaftarkan — karena itu nomor pada
     * pesan memakai nomor pendaftar (bukan nomor tujuan yang dikoreksi).
     */
    public static function pesanAksesLogin(Registration $r): string
    {
        return "Assalamu'alaikum, Bapak/Ibu wali murid a.n. {$r->nama_siswa}.\n\n"
            ."Pendaftaran SPMB SMA IT Arafah dengan nomor {$r->nomor} sudah kami terima. "
            ."Berikut akses login Area Pendaftar untuk melengkapi biodata siswa:\n\n"
            ."Kode akun: {$r->nomor}\n"
            ."Kata sandi: ".($r->whatsapp ?: '(nomor WhatsApp yang didaftarkan)')."\n"
            .'Tautan masuk: '.route('spmb.pendaftar.masuk')."\n\n"
            .'Silakan masuk dengan kode akun dan kata sandi di atas. '
            .'Jika ada kendala, hubungi kembali nomor ini. Terima kasih.';
    }

    /** Pesan singkat pengingat melengkapi formulir (untuk yang masih menggantung). */
    public static function pesanPengingatFormulir(Registration $r): string
    {
        $kurang = KelengkapanFormulir::kurang($r->formulir()->first());

        $daftar = $kurang
            ? "\n\nYang masih kosong:\n- ".implode("\n- ", array_slice($kurang, 0, 12))
            : '';

        return "Assalamu'alaikum, Bapak/Ibu wali murid a.n. {$r->nama_siswa}.\n\n"
            ."Formulir pendaftaran SPMB SMA IT Arafah nomor {$r->nomor} belum selesai diisi."
            .$daftar."\n\n"
            .'Silakan masuk ke Area Pendaftar untuk melanjutkan: '.route('spmb.pendaftar.masuk')."\n"
            .'Kode akun: '.$r->nomor.' · Kata sandi: '.($r->whatsapp ?: '(nomor WhatsApp terdaftar)')."\n\n"
            .'Terima kasih.';
    }

    /**
     * Pesan setelah PANITIA menuntaskan/menyerahkan formulir atas nama wali
     * (dipakai untuk wali yang gagap teknologi): beri tahu bahwa isian sudah beres,
     * pendaftar masuk Tahap tes, dan tunjukkan kartu tesnya.
     */
    public static function pesanFormulirDilengkapi(Registration $r): string
    {
        $r->loadMissing('formulir');
        $kode = $r->kode_tes ? "Kode tes CBT: {$r->kode_tes}\n" : '';

        return "Assalamu'alaikum, Bapak/Ibu wali murid a.n. {$r->nama_siswa}.\n\n"
            ."Alhamdulillah, data/formulir pendaftaran SPMB SMA IT Arafah nomor {$r->nomor} sudah kami lengkapi dan serahkan dari kantor panitia.\n\n"
            ."Pendaftar sekarang masuk TAHAP TES.\n"
            .$kode
            .'Kartu tes bisa dibuka/dicetak panitia kapan saja — Bapak/Ibu tidak perlu mengisi apa pun lagi. '
            ."Kalau ada data yang perlu dibetulkan, cukup balas pesan ini atau hubungi kantor sekolah.\n\n"
            .'Terima kasih.';
    }
}

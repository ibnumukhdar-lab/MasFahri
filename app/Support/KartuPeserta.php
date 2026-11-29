<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Kartu identitas peserta + gaya input nilai untuk halaman penilaian di panel.
 * Dipakai bersama oleh Nilai BTQ dan Wawancara supaya tampilannya sama.
 */
class KartuPeserta
{
    /** Blok CSS (sekali per halaman). Prefix kelas: kp- */
    public static function css(): HtmlString
    {
        return new HtmlString(<<<'HTML'
            <style>
            .kp-kartu{border-radius:16px;padding:16px 18px;margin-bottom:2px;color:#fff;
              background:linear-gradient(135deg,#1b3455 0%,#1f3a5f 55%,#2b5288 100%);
              box-shadow:0 16px 30px -24px rgba(31,58,95,.75)}
            .kp-kartu .kp-k{font-size:11px;letter-spacing:.08em;text-transform:uppercase;opacity:.72;font-weight:700}
            .kp-kartu .kp-t{font-size:19px;font-weight:800;line-height:1.25;margin-top:2px}
            .kp-kartu .kp-n{font-size:13px;opacity:.86;margin-top:2px}
            .kp-kartu .kp-m{font-size:11.5px;opacity:.7;margin-top:1px}
            .kp-chip{display:inline-block;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.18);
              border-radius:999px;padding:3px 10px;font-size:11.5px;font-weight:700;margin:6px 6px 0 0}
            .kp-skor{display:inline-flex;align-items:center;gap:6px;background:#fdd100;color:#1f3a5f;
              border-radius:999px;padding:5px 12px;font-size:13px;font-weight:800;margin:6px 6px 0 0}
            .kp-angka input{min-height:50px;font-size:18px;font-weight:800;text-align:center;
              border-radius:12px;padding:6px 8px;letter-spacing:.02em}
            .kp-cari input{text-transform:uppercase;font-size:17px;font-weight:700;min-height:50px;letter-spacing:.04em}
            @media (max-width:640px){
              .kp-kartu{padding:14px;border-radius:14px}
              .kp-kartu .kp-t{font-size:17px}
              .kp-angka input{min-height:48px;font-size:17px}
            }
            </style>
            HTML);
    }

    /**
     * Kartu identitas peserta.
     *
     * @param  array<string, string|int|null>  $rincian  label => angka (mis. ['Baca' => 85])
     */
    public static function kartu(string $nomor, string $nama, array $rincian = [], ?int $skor = null, string $labelSkor = 'Nilai', ?string $meta = null): HtmlString
    {
        $chips = '';
        foreach ($rincian as $label => $angka) {
            $chips .= '<span class="kp-chip">'.e($label).': '.($angka === null || $angka === '' ? '—' : e((string) $angka)).'</span>';
        }

        $badge = $skor === null
            ? ''
            : '<div><span class="kp-skor">'.$labelSkor.': '.$skor.'</span></div>';

        return new HtmlString(
            '<div class="kp-kartu">'
            .'<div class="kp-k">Nomor pendaftaran</div>'
            .'<div class="kp-t">'.e($nomor).'</div>'
            .'<div class="kp-n">'.e($nama).'</div>'
            .($meta ? '<div class="kp-m">'.e($meta).'</div>' : '')
            .($chips !== '' ? '<div>'.$chips.'</div>' : '')
            .$badge
            .'</div>'
        );
    }

    /** Kotak pencarian nomor pendaftaran (form & modal). */
    public static function inputNomor(): string
    {
        return 'text-transform:uppercase;font-size:17px;font-weight:700;min-height:50px;letter-spacing:.04em';
    }
}

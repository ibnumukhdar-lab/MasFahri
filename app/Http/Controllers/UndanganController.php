<?php

namespace App\Http\Controllers;

use App\Models\Undangan;
use App\Models\UndanganKonfirmasi;
use Illuminate\Http\Request;

/**
 * Halaman undangan GESENTA 2026 + konfirmasi kehadiran.
 *
 * Dua jenis undangan:
 *  - PRIBADI (umum = false): satu tautan satu tamu, nama sudah tercetak.
 *  - UMUM (umum = true): satu tautan untuk banyak orang (mis. guru & pegawai);
 *    pengisi WAJIB menulis nama + memilih unit (KB/TK/SD/SMP Arafah) supaya
 *    panitia tahu siapa saja yang siap hadir.
 *
 * URL: /undangan/gesenta:<slug>  (juga diterima /undangan/gesenta/<slug>).
 */
class UndanganController extends Controller
{
    public function tampil(Request $request, string $nama)
    {
        $undangan = $this->cari($nama);

        $undangan->increment('dibuka');
        $undangan->forceFill(['dibuka_pada' => now()])->save();

        return view('undangan.gesenta', [
            'tamu'    => $undangan,
            'acara'   => config('gesenta'),
            'sukses'  => $request->session()->get('sukses'),
            'unit'    => UndanganKonfirmasi::UNIT,
            'hadir'   => $undangan->jumlahHadir(),
            'orang'   => $undangan->jumlahOrangHadir(),
        ]);
    }

    public function rsvp(Request $request, string $nama)
    {
        $undangan = $this->cari($nama);

        // ---------- UNDANGAN UMUM: banyak pengisi, nama + unit wajib ----------
        if ($undangan->butuhDataPengisi()) {
            $data = $request->validate([
                'nama'         => 'required|string|max:120',
                'unit'         => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(UndanganKonfirmasi::UNIT))],
                'status_hadir' => 'required|in:hadir,tidak',
                'jumlah_hadir' => 'nullable|integer|min:1|max:10',
                'pesan'        => 'nullable|string|max:300',
            ], [
                'nama.required' => 'Nama lengkap wajib diisi.',
                'unit.required' => 'Silakan pilih unit.',
                'unit.in'       => 'Unit yang dipilih tidak dikenal.',
                'status_hadir.required' => 'Silakan pilih konfirmasi kehadiran.',
                'jumlah_hadir.max' => 'Jumlah yang hadir maksimal 10 orang.',
                'pesan.max' => 'Pesan maksimal 300 huruf.',
            ]);

            $namaBersih = trim(preg_replace('/\s+/', ' ', $data['nama']));

            // Nama sama (tanpa beda huruf besar/kecil) → perbarui, jangan dobel.
            $konfirmasi = UndanganKonfirmasi::where('undangan_id', $undangan->id)
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($namaBersih)])
                ->first();

            $isi = [
                'nama'         => $namaBersih,
                'unit'         => $data['unit'],
                'status_hadir' => $data['status_hadir'],
                'jumlah_hadir' => $data['status_hadir'] === 'hadir' ? ($data['jumlah_hadir'] ?? 1) : 0,
                'pesan'        => $data['pesan'] ?? null,
                'ip'           => $request->ip(),
            ];

            if ($konfirmasi) {
                $konfirmasi->update($isi);
            } else {
                $konfirmasi = UndanganKonfirmasi::create($isi + ['undangan_id' => $undangan->id]);
            }

            $pesanSukses = $data['status_hadir'] === 'hadir'
                ? "Terima kasih, {$namaBersih} ({$data['unit']}) — kehadiran " . ($isi['jumlah_hadir']) . ' orang sudah tercatat.'
                : "Terima kasih, {$namaBersih} ({$data['unit']}) — kabar tidak hadir sudah kami catat.";

            return redirect()->to($undangan->tautan . '#konfirmasi')->with('sukses', $pesanSukses);
        }

        // ---------- UNDANGAN PRIBADI: satu tamu, nama dari record ----------
        $data = $request->validate([
            'status_hadir' => 'required|in:hadir,tidak',
            'jumlah_hadir' => 'nullable|integer|min:1|max:10',
            'pesan'        => 'nullable|string|max:300',
        ], [
            'status_hadir.required' => 'Silakan pilih konfirmasi kehadiran.',
            'jumlah_hadir.max'      => 'Jumlah yang hadir maksimal 10 orang.',
            'pesan.max'             => 'Pesan maksimal 300 huruf.',
        ]);

        $jumlah = $data['status_hadir'] === 'hadir' ? ($data['jumlah_hadir'] ?? 1) : 0;

        $undangan->update([
            'status_hadir' => $data['status_hadir'],
            'jumlah_hadir' => $jumlah,
            'pesan'        => $data['pesan'] ?? null,
        ]);

        UndanganKonfirmasi::updateOrCreate(
            ['undangan_id' => $undangan->id, 'nama' => $undangan->nama_tamu],
            [
                'status_hadir' => $data['status_hadir'],
                'jumlah_hadir' => $jumlah,
                'pesan'        => $data['pesan'] ?? null,
                'ip'           => $request->ip(),
            ]
        );

        $pesan = $data['status_hadir'] === 'hadir'
            ? 'Terima kasih, konfirmasi kehadiran Bapak/Ibu sudah kami catat.'
            : 'Terima kasih atas kabarnya. Semoga Allah membalas kebaikan Bapak/Ibu.';

        return redirect()->to($undangan->tautan . '#konfirmasi')->with('sukses', $pesan);
    }

    /** Bentuk URL alternatif: /undangan/gesenta:<slug> (satu segmen). */
    public function tampilKode(Request $request, string $kode)
    {
        return $this->tampil($request, $this->bersihkan($kode));
    }

    public function rsvpKode(Request $request, string $kode)
    {
        return $this->rsvp($request, $this->bersihkan($kode));
    }

    private function bersihkan(string $kode): string
    {
        return preg_replace('/^gesenta:+/i', '', trim(urldecode($kode))) ?: '';
    }

    private function cari(string $nama): Undangan
    {
        $slug = $this->bersihkan($nama);

        $undangan = Undangan::where('slug', $slug)->where('aktif', true)->first();

        abort_if(! $undangan, 404, 'Undangan tidak ditemukan. Periksa kembali tautan dari panitia.');
        abort_if($slug === '', 404);

        return $undangan;
    }
}

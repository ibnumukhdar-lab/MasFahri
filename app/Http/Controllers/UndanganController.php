<?php

namespace App\Http\Controllers;

use App\Models\Undangan;
use Illuminate\Http\Request;

/**
 * Halaman undangan GESENTA 2026 per tamu + konfirmasi kehadiran.
 * URL: /undangan/gesenta:<slug>  (juga diterima /undangan/gesenta/<slug>).
 */
class UndanganController extends Controller
{
    public function tampil(Request $request, string $nama)
    {
        $undangan = $this->cari($nama);

        // Hitung berapa kali tautan dibuka (untuk laporan panitia).
        $undangan->increment('dibuka');
        $undangan->forceFill(['dibuka_pada' => now()])->save();

        return view('undangan.gesenta', [
            'tamu'  => $undangan,
            'acara' => config('gesenta'),
            'sukses' => $request->session()->get('sukses'),
        ]);
    }

    public function rsvp(Request $request, string $nama)
    {
        $undangan = $this->cari($nama);

        $data = $request->validate([
            'status_hadir' => 'required|in:hadir,tidak',
            'jumlah_hadir' => 'nullable|integer|min:1|max:10',
            'pesan'        => 'nullable|string|max:300',
        ], [
            'status_hadir.required' => 'Silakan pilih konfirmasi kehadiran.',
            'jumlah_hadir.max'      => 'Jumlah yang hadir maksimal 10 orang.',
            'pesan.max'             => 'Pesan maksimal 300 huruf.',
        ]);

        $undangan->update([
            'status_hadir' => $data['status_hadir'],
            'jumlah_hadir' => $data['status_hadir'] === 'hadir' ? ($data['jumlah_hadir'] ?? 1) : 0,
            'pesan'        => $data['pesan'] ?? null,
        ]);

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

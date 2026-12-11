<?php

namespace App\Http\Controllers;

use App\Models\Undangan;
use App\Support\RekapUndangan;
use Illuminate\Http\Request;

/** Ekspor & cetak ikhtisar konfirmasi undangan (khusus pengelola panel). */
class IkhtisarUndanganController extends Controller
{
    public function ekspor(Request $request)
    {
        $this->izinkan($request);

        $kategori = (string) $request->query('kategori', '');
        $hadir = RekapUndangan::konfirmasi('hadir', $kategori);
        $tidak = RekapUndangan::konfirmasi('tidak', $kategori);

        $namaBerkas = 'ikhtisar-undangan-gesenta-' . now()->format('Ymd-Hi') . '.csv';

        return response()->streamDownload(function () use ($hadir, $tidak) {
            $keluar = fopen('php://output', 'w');
            fwrite($keluar, "\xEF\xBB\xBF");

            fputcsv($keluar, ['Status', 'Nama', 'Unit', 'Kategori', 'Undangan', 'Jumlah', 'Waktu', 'Pesan']);

            foreach ($hadir as $k) {
                fputcsv($keluar, [
                    'Hadir', $k->nama, $k->unit, Undangan::KATEGORI[$k->undangan->kategori ?? ''] ?? '',
                    $k->undangan->nama_tamu ?? '', $k->jumlah_hadir ?? 1,
                    $k->updated_at?->format('Y-m-d H:i'), $k->pesan,
                ]);
            }

            foreach ($tidak as $k) {
                fputcsv($keluar, [
                    'Tidak hadir', $k->nama, $k->unit, Undangan::KATEGORI[$k->undangan->kategori ?? ''] ?? '',
                    $k->undangan->nama_tamu ?? '', 0,
                    $k->updated_at?->format('Y-m-d H:i'), $k->pesan,
                ]);
            }

            fclose($keluar);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function cetak(Request $request)
    {
        $this->izinkan($request);

        $kategori = (string) $request->query('kategori', '');

        return view('undangan.ikhtisar-cetak', [
            'ringkas' => RekapUndangan::ringkas(),
            'hadir'   => RekapUndangan::konfirmasi('hadir', $kategori),
            'tidak'   => RekapUndangan::konfirmasi('tidak', $kategori),
            'kategori' => $kategori,
            'acara'   => config('gesenta'),
        ]);
    }

    private function izinkan(Request $request): void
    {
        $pengguna = $request->user();

        abort_if(! $pengguna, 403);
        abort_if(! in_array($pengguna->peran, ['super_admin', 'admin', 'operator_website'], true), 403);
    }
}

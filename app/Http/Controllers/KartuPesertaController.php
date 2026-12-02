<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Kartu peserta tes SPMB versi panitia — siap cetak.
 *
 * Dipakai ketika pendaftar tidak bisa mencetak sendiri atau lupa membawa
 * kartunya: panitia membuka kartu dari panel /kelola lalu mencetaknya.
 */
class KartuPesertaController extends Controller
{
    /** Satu kartu: /kartu-peserta/{registration} */
    public function cetak(Registration $registration)
    {
        $this->siapkan();

        $registrasi = $registration->loadMissing(['gelombang', 'formulir', 'biodata']);

        return view('kartu-peserta', [
            'daftar' => collect([$registrasi]),
            'cetakOleh' => auth()->user()?->name,
        ]);
    }

    /** Banyak kartu sekaligus: /kartu-peserta?ids=1,2,3 (maks 60) */
    public function banyak(Request $request)
    {
        $this->siapkan();

        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($v) => (int) trim($v))
            ->filter()
            ->unique()
            ->take(60)
            ->values();

        abort_if($ids->isEmpty(), 404);

        $daftar = Registration::query()
            ->with(['gelombang', 'formulir', 'biodata'])
            ->whereIn('id', $ids)
            ->orderBy('nama_siswa')
            ->get();

        abort_if($daftar->isEmpty(), 404);

        return view('kartu-peserta', [
            'daftar' => $daftar,
            'cetakOleh' => auth()->user()?->name,
        ]);
    }

    /** Hanya pengguna panel (/kelola) yang boleh mencetak. */
    private function siapkan(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->canAccessPanel(Filament::getPanel('kelola')), 403);
    }
}

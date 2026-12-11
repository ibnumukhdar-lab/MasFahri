<?php

namespace App\Http\Controllers;

use App\Models\FootingSuara;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * FOOTING GESENTA 2026 — pemungutan suara penampilan favorit.
 *
 * Halaman:
 *  - /footing        : form pilih penampilan (dibagikan ke orang tua & tamu)
 *  - /footing/hasil  : papan hasil (bisa ditayangkan/diproyeksikan)
 *  - /footing/data   : JSON untuk penyegaran otomatis papan hasil
 *
 * Satu perangkat = satu suara (cookie `footing_sidik`), bukan berdasarkan login.
 */
class FootingController extends Controller
{
    public function index(Request $request)
    {
        $sidik = $request->cookie('footing_sidik');

        return view('undangan.footing', [
            'acara'     => config('gesenta'),
            'status'    => FootingSuara::status(),
            'sudah'     => $sidik ? FootingSuara::where('sidik', $sidik)->first() : null,
            'kategori'  => FootingSuara::KATEGORI,
            'total'     => FootingSuara::count(),
            'sukses'    => $request->session()->get('sukses'),
            'galat'     => $request->session()->get('galat'),
        ]);
    }

    public function simpan(Request $request)
    {
        if (FootingSuara::status() === 'tutup') {
            return redirect()->route('footing.hasil')->with('galat', 'Pemungutan suara sudah ditutup.');
        }

        $jumlah = count((array) config('gesenta.penampilan', []));

        $data = $request->validate([
            'penampilan' => ['required', 'integer', 'min:1', 'max:' . $jumlah],
            'nama'       => 'nullable|string|max:100',
            'kategori'   => 'nullable|in:' . implode(',', array_keys(FootingSuara::KATEGORI)),
        ], [
            'penampilan.required' => 'Silakan pilih salah satu penampilan.',
            'penampilan.min'      => 'Pilihan penampilan tidak dikenal.',
            'penampilan.max'      => 'Pilihan penampilan tidak dikenal.',
            'kategori.in'         => 'Kategori pemilih tidak dikenal.',
            'nama.max'            => 'Nama maksimal 100 huruf.',
        ]);

        $sidik = $request->cookie('footing_sidik');

        if (! $sidik) {
            $sidik = hash('sha256', Str::random(32) . '|' . $request->ip() . '|' . $request->userAgent());
            cookie()->queue(cookie('footing_sidik', $sidik, 60 * 24 * 365 * 2));
        }

        if (FootingSuara::where('sidik', $sidik)->exists()) {
            return redirect()->route('footing.hasil')->with('galat', 'Perangkat ini sudah mengirim suara.');
        }

        FootingSuara::create([
            'penampilan' => (int) $data['penampilan'],
            'nama'       => filled($data['nama'] ?? null) ? trim($data['nama']) : null,
            'kategori'   => $data['kategori'] ?? null,
            'sidik'      => $sidik,
            'ip'         => $request->ip(),
        ]);

        $namaPenampilan = config('gesenta.penampilan')[$data['penampilan'] - 1] ?? '';

        return redirect()->route('footing.hasil')
            ->with('sukses', 'Terima kasih! Suara Anda untuk "' . $namaPenampilan . '" sudah tercatat.');
    }

    public function hasil(Request $request)
    {
        return view('undangan.footing-hasil', [
            'acara'  => config('gesenta'),
            'hasil'  => FootingSuara::hasil(),
            'status' => FootingSuara::status(),
            'sukses' => $request->session()->get('sukses'),
            'galat'  => $request->session()->get('galat'),
        ]);
    }

    public function data()
    {
        $hasil = FootingSuara::hasil();

        return response()->json([
            'status' => FootingSuara::status(),
            'total'  => $hasil['total'],
            'baris'  => array_map(fn ($b) => [
                'nomor'  => $b['nomor'],
                'nama'   => $b['nama'],
                'suara'  => $b['suara'],
                'persen' => $b['persen'],
                'rank'   => $b['rank'],
            ], $hasil['baris']),
            'diperbarui' => now()->format('H:i:s'),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use App\Models\SpmbFormulir;
use App\Support\FormulirSpmb;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Panitia mengisi / membetulkan Formulir Pendaftaran Murid Baru dari panel.
 *
 * Dua tombol, sama seperti yang dilihat pendaftar:
 *   - aksi=simpan    → draf (boleh sebagian, pas foto menyusul)
 *   - aksi=serahkan  → semua kolom wajib + pas foto wajib; formulir final,
 *                      biodata ikut disinkronkan, status naik ke Tahap tes.
 *
 * Dipakai untuk wali murid yang gagap teknologi: panitia yang menuntaskan isian,
 * dan jejaknya dicatat (petugas + waktu + siapa yang menyerahkan).
 */
class FormulirPanitiaController extends Controller
{
    public function simpan(Request $request, Registration $registration)
    {
        $this->siapkan();

        $serahkan = $request->input('aksi') === 'serahkan';

        $data = $request->validate(
            FormulirSpmb::aturan($serahkan),
            FormulirSpmb::PESAN,
            FormulirSpmb::ATRIBUT,
        );

        $formulir = SpmbFormulir::firstOrNew(['registration_id' => $registration->id]);

        if ($request->hasFile('foto')) {
            $data['foto_latar_merah'] = FormulirSpmb::simpanFoto($registration, $request->file('foto'));
        }

        unset($data['foto']);

        // Jejak petugas: siapa panitia yang menyentuh formulir ini.
        $data['petugas_id'] = auth()->id();
        $data['petugas_nama'] = auth()->user()?->name;
        $data['petugas_pada'] = now();
        $data['disimpan_pada'] = $formulir->disimpan_pada ?? now();

        if (! $serahkan) {
            $formulir->fill($data);
            $formulir->registration_id = $registration->id;
            $formulir->save();

            return redirect()
                ->to(RegistrationResource::getUrl('kelengkapan', ['record' => $registration]).'#ubah-formulir')
                ->with('sukses', 'Draf isian formulir '.$registration->nomor.' tersimpan. Isian masih bisa dilengkapi dan diserahkan kapan saja.');
        }

        // Mode serahkan: pas foto wajib ada (yang baru diunggah atau yang lama).
        if (! filled($data['foto_latar_merah'] ?? $formulir->foto_latar_merah)) {
            return back()
                ->withErrors(['foto' => 'Pas foto latar merah wajib diunggah sebelum formulir diserahkan.'])
                ->withInput();
        }

        $data['diserahkan_oleh'] = 'panitia';

        $naik = FormulirSpmb::serahkan($registration, $formulir, $data);

        $pesan = 'Formulir '.$registration->nomor.' sudah DISERAHKAN atas nama pendaftar. '
            .($naik
                ? 'Status pindah ke Tahap tes dan kode tes '.$registration->fresh()->kode_tes.' sudah terbit.'
                : 'Status tidak diubah karena pendaftar sudah berada di tahap '.Registration::STATUS[$registration->status].'.');

        return redirect()
            ->to(RegistrationResource::getUrl('kelengkapan', ['record' => $registration]).'#ubah-formulir')
            ->with('sukses', $pesan);
    }

    /** Hanya pengguna panel /kelola (panitia SPMB dan pengelola penuh). */
    private function siapkan(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->canAccessPanel(Filament::getPanel('kelola')), 403);
    }
}

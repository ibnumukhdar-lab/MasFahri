<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use App\Models\SpmbFormulir;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Panitia melengkapi / membetulkan isian Formulir Pendaftaran Murid Baru
 * dari panel (mis. pendaftar gaptek atau ada kolom yang masih kosong).
 */
class FormulirPanitiaController extends Controller
{
    public function simpan(Request $request, Registration $registration)
    {
        $this->siapkan();

        $data = $request->validate([
            'nama_panggilan' => ['nullable', 'string', 'max:100'],
            'nisn' => ['nullable', 'digits:10'],
            'nik' => ['nullable', 'digits:16'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'golongan_darah' => ['nullable', 'in:A,B,AB,O,-'],
            'suku_bangsa' => ['nullable', 'string', 'max:80'],
            'anak_ke' => ['nullable', 'integer', 'min:1', 'max:20'],
            'dari_bersaudara' => ['nullable', 'integer', 'min:1', 'max:30'],
            'alamat_jalan' => ['nullable', 'string', 'max:255'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'alamat_ortu' => ['nullable', 'string', 'max:500'],
            'ayah_nama' => ['nullable', 'string', 'max:120'],
            'ayah_ttl' => ['nullable', 'string', 'max:150'],
            'ayah_pendidikan' => ['nullable', 'string', 'max:60'],
            'ayah_pekerjaan' => ['nullable', 'string', 'max:120'],
            'ayah_penghasilan' => ['nullable', 'in:<2jt,2-5jt,>5jt'],
            'ayah_telepon' => ['nullable', 'string', 'max:25'],
            'ibu_nama' => ['nullable', 'string', 'max:120'],
            'ibu_ttl' => ['nullable', 'string', 'max:150'],
            'ibu_pendidikan' => ['nullable', 'string', 'max:60'],
            'ibu_pekerjaan' => ['nullable', 'string', 'max:120'],
            'ibu_penghasilan' => ['nullable', 'in:<2jt,2-5jt,>5jt'],
            'ibu_telepon' => ['nullable', 'string', 'max:25'],
            'foto' => ['nullable', 'image', 'max:4096'],
        ], [
            'nisn.digits' => 'NISN harus 10 angka.',
            'nik.digits' => 'NIK harus 16 angka.',
            'foto.image' => 'Pas foto harus berupa gambar (JPG/PNG/WEBP).',
            'foto.max' => 'Ukuran pas foto maksimal 4 MB.',
        ]);

        $formulir = SpmbFormulir::firstOrNew(['registration_id' => $registration->id]);

        if ($request->hasFile('foto')) {
            $berkas = $request->file('foto');
            $nama = $registration->nomor.'-'.bin2hex(random_bytes(3)).'.'.$berkas->getClientOriginalExtension();
            Storage::disk('media')->putFileAs('spmb-formulir', $berkas, $nama);
            $data['foto_latar_merah'] = 'spmb-formulir/'.$nama;
        }

        unset($data['foto']);

        $formulir->fill($data);
        $formulir->registration_id = $registration->id;
        $formulir->disimpan_pada = $formulir->disimpan_pada ?? now();
        $formulir->save();

        return redirect()
            ->to(RegistrationResource::getUrl('kelengkapan', ['record' => $registration]))
            ->with('sukses', 'Isian formulir '.$registration->nomor.' tersimpan.');
    }

    /** Hanya pengguna panel /kelola (panitia SPMB dan pengelola penuh). */
    private function siapkan(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->canAccessPanel(Filament::getPanel('kelola')), 403);
    }
}

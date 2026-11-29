<?php

namespace App\Filament\Resources\SpmbWawancaras\Pages;

use App\Filament\Resources\SpmbWawancaras\SpmbWawancaraResource;
use App\Models\Registration;
use App\Models\SpmbWawancara;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Halaman /wawancara/create: minta NOMOR PENDAFTARAN dulu.
 * Setelah nomor benar, siswa dibuka di halaman penilaian wawancara (edit).
 */
class CreateSpmbWawancara extends CreateRecord
{
    protected static string $resource = SpmbWawancaraResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Peserta ditemukan — lanjut isi nilai wawancara';
    }

    protected function handleRecordCreation(array $data): Model
    {
        $registrasi = Registration::cariNomor($data['nomor_cari'] ?? null);

        if (! $registrasi) {
            throw ValidationException::withMessages([
                'data.nomor_cari' => 'Nomor pendaftaran tidak ditemukan. Contoh yang benar: SPMB-2027-0001.',
            ]);
        }

        // Satu siswa satu baris nilai — nomor yang sama membuka yang sudah ada,
        // dan pengujinya disamakan dengan akun yang sedang login.
        $baris = SpmbWawancara::firstOrCreate(
            ['registration_id' => $registrasi->id],
            ['tanggal' => now()->toDateString()],
        );

        $baris->penilai = auth()->user()?->name;
        $baris->save();

        return $baris;
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()
                ->label('Oke, buka wawancara')
                ->icon('heroicon-o-arrow-right')
                ->extraAttributes(['style' => 'min-height:46px;padding-inline:22px']),

            $this->getCancelFormAction()->label('Batal'),
        ];
    }
}

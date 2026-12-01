<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

/**
 * Panitia membantu membetulkan data pendaftar (mis. pendaftar gagap teknologi).
 *
 * Pengaman yang sama seperti aksi "Ubah status": status tidak boleh melompat ke
 * Tahap tes selama formulir belum diserahkan, dan kode tes diterbitkan otomatis
 * begitu status menjadi Tahap tes.
 */
class EditRegistration extends EditRecord
{
    protected static string $resource = RegistrationResource::class;

    public function getTitle(): string
    {
        return 'Ubah data · '.$this->record->nomor;
    }

    public function getSubheading(): ?string
    {
        return 'Perubahan di sini langsung terlihat oleh pendaftar di Area Pendaftar.';
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['status'] ?? null) === 'tes'
            && ! $this->record->formulir()->whereNotNull('terkirim_pada')->exists()) {
            Notification::make()
                ->title('Formulir belum diserahkan')
                ->body('Status TIDAK diubah. Minta pendaftar menyerahkan formulir dulu; status berpindah otomatis ke Tahap tes.')
                ->warning()
                ->send();

            $this->halt();
        }

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var Registration $record */
        $record = $this->record;

        if ($record->status === 'tes') {
            $record->pastikanKodeTes();
        }

        Notification::make()
            ->title('Data diperbarui')
            ->body($record->nomor.' · '.$record->nama_siswa)
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return RegistrationResource::getUrl('view', ['record' => $this->record]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kelengkapan')
                ->label('Cek kelengkapan data')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('gray')
                ->url(fn (): string => RegistrationResource::getUrl('kelengkapan', ['record' => $this->record])),

            Action::make('lihat')
                ->label('Lihat detail')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(fn (): string => RegistrationResource::getUrl('view', ['record' => $this->record])),
        ];
    }
}

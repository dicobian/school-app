<?php

// namespace App\Filament\Resources\TransaksiPembayarans\Pages;

// use App\Filament\Resources\TransaksiPembayarans\TransaksiPembayaranResource;
// use Filament\Resources\Pages\CreateRecord;

// class CreateTransaksiPembayaran extends CreateRecord
// {
//     protected static string $resource = TransaksiPembayaranResource::class;
// }

namespace App\Filament\Resources\TransaksiPembayarans\Pages;

// use App\Actions\RecordPayment;
use App\Actions\RecordPayment;
use App\Filament\Resources\TransaksiPembayarans\TransaksiPembayaranResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateTransaksiPembayaran extends CreateRecord
{
    protected static string $resource = TransaksiPembayaranResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // dari Repeater, ambil hanya baris yang toggle "Bayar"-nya menyala
        // hasil: [bill_id => nominal bayar]
        $alokasi = collect($data['items'] ?? [])
            ->where('pilih', true)
            ->pluck('bayar', 'bill_id')
            ->all();

        try {
            return app(RecordPayment::class)->handle(
                (int) ($data['student_id'] ?? 0),
                $alokasi,
                $data,
            );
        } catch (ValidationException $e) {
            Notification::make()
                ->title('Pembayaran gagal disimpan')
                ->body(collect($e->errors())->flatten()->first())
                ->danger()
                ->send();

            $this->halt();   // batalkan proses simpan, form tetap terbuka
            throw $e;
        }
    }
}

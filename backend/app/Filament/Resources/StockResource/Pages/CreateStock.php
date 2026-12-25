<?php

namespace App\Filament\Resources\StockResource\Pages;

use App\Filament\Resources\StockResource;
use App\Models\Stock;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreateStock extends CreateRecord
{
    protected static string $resource = StockResource::class;

    /**
     * Override handleRecordCreation to support bulk voucher import.
     * When type = 'voucher', split voucher_codes by comma and create multiple records.
     */
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        // === Bulk Voucher Import ===
        if (($data['type'] ?? '') === 'voucher' && !empty($data['voucher_codes'])) {
            $codes = array_filter(
                array_map('trim', explode(',', $data['voucher_codes']))
            );

            if (empty($codes)) {
                Notification::make()
                    ->title('Gagal')
                    ->body('Tidak ada kode voucher yang valid.')
                    ->danger()
                    ->send();

                // Return a dummy record (will redirect anyway)
                return Stock::create([
                    'product_id'   => $data['product_id'],
                    'type'         => 'voucher',
                    'voucher_code' => 'INVALID',
                    'status'       => 'available',
                ]);
            }

            $created = 0;
            $lastStock = null;

            foreach ($codes as $code) {
                $lastStock = Stock::create([
                    'product_id'   => $data['product_id'],
                    'type'         => 'voucher',
                    'voucher_code' => $code,
                    'status'       => 'available',
                ]);
                $created++;
            }

            Notification::make()
                ->title('Berhasil!')
                ->body("Berhasil menambahkan {$created} kode voucher.")
                ->success()
                ->send();

            return $lastStock;
        }

        // === Single Apps Premium ===
        return Stock::create([
            'product_id' => $data['product_id'],
            'type'       => $data['type'],
            'email'      => $data['email'] ?? null,
            'password'   => $data['password'] ?? null,
            'pin'        => $data['pin'] ?? null,
            'status'     => 'available',
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

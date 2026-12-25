<?php

namespace App\Filament\Resources\DigisellerProductResource\Pages;

use App\Filament\Resources\DigisellerProductResource;
use Filament\Resources\Pages\ManageRecords;
use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Pages\Actions\Action;

class ManageDigisellerProducts extends ManageRecords
{
    protected static string $resource = DigisellerProductResource::class;

    protected function getActions(): array
    {
        return [

            // ======================================================
            // 🔹 ADD PRODUK BY BRAND — Tambahkan produk ke Digiseller
            // ======================================================
            Action::make('addProducts')
                ->label('Add Produk')
                ->color('success')
                ->form([
                    Select::make('brand')
                        ->label('Pilih Brand')
                        ->options(
                            Product::select('brand')->distinct()->pluck('brand', 'brand')
                        )
                        ->required()
                        ->searchable()
                        ->live(),

                    \Filament\Forms\Components\CheckboxList::make('product_ids')
                        ->label('Pilih Produk')
                        ->columns(2)
                        ->searchable()
                        ->visible(fn($get) => $get('brand'))
                        ->options(
                            fn($get) =>
                            Product::where('brand', $get('brand'))
                                ->orderBy('title')
                                ->pluck('title', 'id')
                        ),
                ])
                ->action(function ($data) {
                    Product::whereIn('id', $data['product_ids'])
                        ->update(['is_seller_product' => true]);
                }),

            // ======================================================
            // 🔵 UPDATE PRODUK SELLER → Harga Platinum & Status
            // ======================================================
            Action::make('updateSellerProducts')
                ->label('Update Produk Digiseller')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->form([
                    Select::make('brand')
                        ->label('Pilih Brand')
                        ->options(
                            Product::where('is_seller_product', true)
                                ->select('brand')
                                ->distinct()
                                ->pluck('brand', 'brand')
                        )
                        ->required()
                        ->searchable(),
                ])
                ->requiresConfirmation()
                ->modalHeading('Update Produk Digiseller Per Brand')
                ->modalDescription('Hanya produk dalam brand ini yang akan diupdate ke Digiflazz Seller.')
                ->action(function ($data) {

                    $brand = $data['brand'];

                    $products = Product::where('is_seller_product', true)
                        ->where('brand', $brand)
                        ->get();

                    if ($products->isEmpty()) {
                        \Filament\Notifications\Notification::make()
                            ->title('Tidak ada produk Digiseller dalam brand ini')
                            ->warning()
                            ->send();
                        return;
                    }

                    $controller = app(\App\Http\Controllers\Api\DigiflazzSellerController::class);
                    $success = 0;
                    $failed  = 0;

                    foreach ($products as $product) {

                        $result = $controller->updateProductSeller(
                            pulsaCode: $product->code,
                            price: (int) $product->selling_price_gold,
                            status: (int) $product->status
                        );

                        if ($result['success']) {
                            $success++;
                        } else {
                            $failed++;

                            \Filament\Notifications\Notification::make()
                                ->title("Gagal update {$product->code}")
                                ->body($result['response']['data']['message'] ?? 'Error tidak diketahui.')
                                ->danger()
                                ->send();
                        }

                        // Tetap beri jeda kecil agar aman
                        usleep(350000); // 0.35 detik (≈100 req/menit aman)
                    }

                    \Filament\Notifications\Notification::make()
                        ->title("Update produk Digiflazz: {$brand}")
                        ->body("Sukses: {$success}, Gagal: {$failed}")
                        ->success()
                        ->send();
                }),

        ];
    }
}

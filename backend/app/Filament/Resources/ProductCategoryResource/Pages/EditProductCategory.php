<?php

namespace App\Filament\Resources\ProductCategoryResource\Pages;

use App\Filament\Resources\ProductCategoryResource;
use App\Models\Product;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProductCategory extends EditRecord
{
    protected static string $resource = ProductCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * Load product_ids yang sudah terkategorikan saat form dibuka
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $categoryId = (string) $this->record->id;

        $data['product_ids'] = Product::where('category', $categoryId)
            ->pluck('id')
            ->toArray();

        return $data;
    }

    /**
     * Simpan perubahan kategori produk setelah save
     */
    protected function afterSave(): void
    {
        $productIds = $this->data['product_ids'] ?? [];
        $categoryId = (string) $this->record->id;

        // Hapus kategori dari produk yang tidak dicentang lagi
        // Hanya update produk yang memang punya kategori ini
        Product::where('category', $categoryId)
            ->when(!empty($productIds), fn($q) => $q->whereNotIn('id', $productIds))
            ->update(['category' => null]);

        // Set kategori untuk produk yang dicentang
        if (!empty($productIds)) {
            Product::whereIn('id', $productIds)
                ->update(['category' => $categoryId]);
        }
    }
}

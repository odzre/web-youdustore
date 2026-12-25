<?php

namespace App\Filament\Resources\ProductCategoryResource\Pages;

use App\Filament\Resources\ProductCategoryResource;
use App\Models\Product;
use Filament\Resources\Pages\CreateRecord;

class CreateProductCategory extends CreateRecord
{
    protected static string $resource = ProductCategoryResource::class;

    /**
     * Setelah kategori dibuat, assign produk yang dicentang
     */
    protected function afterCreate(): void
    {
        $productIds = $this->data['product_ids'] ?? [];
        $categoryId = (string) $this->record->id;

        if (!empty($productIds)) {
            Product::whereIn('id', $productIds)
                ->update(['category' => $categoryId]);
        }
    }
}

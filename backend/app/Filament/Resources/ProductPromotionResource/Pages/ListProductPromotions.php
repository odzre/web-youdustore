<?php

namespace App\Filament\Resources\ProductPromotionResource\Pages;

use App\Filament\Resources\ProductPromotionResource;
use App\Models\ProductPromotion;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProductPromotions extends ListRecords
{
    protected static string $resource = ProductPromotionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function getTableQuery(): Builder
    {

        ProductPromotion::where('is_active', 1)
            ->where('end_at', '<', now())
            ->update(['is_active' => 0]);


        return parent::getTableQuery();
    }
}

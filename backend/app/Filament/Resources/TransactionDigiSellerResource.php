<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransactionDigiSellerResource\Pages;
use App\Filament\Resources\TransactionDigiSellerResource\Widgets;
use App\Models\DigiflazzSellerOrder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Carbon\Carbon;

class TransactionDigiSellerResource extends Resource
{
    protected static ?string $model = DigiflazzSellerOrder::class;


    protected static ?string $navigationIcon = 'heroicon-o-queue-list';

    protected static ?string $navigationLabel = 'Transaksi Seller';
    protected static ?string $pluralLabel = 'Transaksi Seller Digiflazz';
    protected static ?string $navigationGroup = 'Manajemen Seller Digiflazz';

    public static function shouldRegisterNavigation(): bool
    {
        return filter_var(config('services.providers.digiflazzSeller'), FILTER_VALIDATE_BOOLEAN);
    }


    public static function getWidgets(): array
    {
        return [
            Widgets\TransactionStatsdigi::class,
        ];
    }


    public static function getNavigationBadge(): ?string
    {
        return (string) \App\Models\DigiflazzSellerOrder::where('buy_status', 'Sukses')
            ->whereDate('created_at', Carbon::today())
            ->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactionDigiSeller::route('/'),
        ];
    }
}

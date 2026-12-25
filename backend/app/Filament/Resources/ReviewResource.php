<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages;
use App\Models\Review;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static ?string $navigationLabel = 'Reviews';
    protected static ?string $pluralModelLabel = 'Reviews';
    protected static ?string $navigationIcon = 'heroicon-o-star';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Textarea::make('comment')
                ->label('Komentar')
                ->required()
                ->rows(4)
                ->maxLength(1000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_id')->label('Order ID')->searchable(),
                Tables\Columns\TextColumn::make('product_name')->label('Games')->sortable(),
                Tables\Columns\TextColumn::make('product')->label('Product'),
                Tables\Columns\TextColumn::make('whatsapp')->label('WhatsApp'),
                Tables\Columns\TextColumn::make('rating')
                    ->label('⭐')
                    ->sortable()
                    ->formatStateUsing(fn($state) => str_repeat('⭐', $state)),
                Tables\Columns\TextColumn::make('comment')->label('Komentar')->limit(60),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y, H:i:s'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Edit Komentar')
                    ->icon('heroicon-o-pencil')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Komentar')
                            ->required()
                            ->rows(4)
                            ->maxLength(1000),
                    ]),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReviews::route('/'),
            'edit' => Pages\EditReview::route('/{record}/edit'),
        ];
    }
}

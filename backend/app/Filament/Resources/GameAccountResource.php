<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GameAccountResource\Pages;
use App\Filament\Resources\GameAccountResource\RelationManagers;
use App\Models\GameAccount;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class GameAccountResource extends Resource
{
    protected static ?string $model = GameAccount::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Akun Game';
    protected static ?string $pluralLabel = 'Akun Game';
    protected static ?string $navigationGroup = 'Manajemen Akun Game';

    protected static bool $shouldRegisterNavigation = false;
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('code_account')
                    ->label('Kode Akun')
                    ->helperText('Kode akun harus sama dengan kode produk')
                    ->required()
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('email')
                    ->required(),
                Forms\Components\TextInput::make('password')
                    ->required(),
                Forms\Components\TextInput::make('email_recovery')
                    ->label('Email Recovery')
                    ->nullable(),
                Forms\Components\TextInput::make('password_recovery')
                    ->label('Password Recovery')
                    ->nullable(),
                Forms\Components\TextInput::make('link_webmail')
                    ->label('Link Webmail')
                    ->nullable(),
                Forms\Components\Textarea::make('descriptions')
                    ->label('Deskripsi')
                    ->nullable(),
                Forms\Components\TextInput::make('stok')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Forms\Components\Select::make('status')
                    ->options([
                        'available' => 'Tersedia',
                        'sold' => 'Terjual',
                        'inactive' => 'Tidak Aktif',
                    ])
                    ->default('available')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code_account')->label('Kode Akun')->searchable(),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('stok')->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'sold'      => 'warning',
                        'inactive'  => 'danger',
                        default     => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGameAccounts::route('/'),
            'create' => Pages\CreateGameAccount::route('/create'),
            'edit' => Pages\EditGameAccount::route('/{record}/edit'),
        ];
    }
}

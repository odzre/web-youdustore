<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GameConfigurationResource\Pages;
use App\Models\GameConfiguration;
use App\Models\Game;
use Filament\Forms\Components;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Filament\Forms\Components\Placeholder;

class GameConfigurationResource extends Resource
{
    protected static ?string $model = GameConfiguration::class;

    protected static ?string $navigationGroup = 'Manajemen Game';
    protected static ?string $navigationLabel = 'Konfigurasi';
    protected static ?string $pluralModelLabel = 'Konfigurasi Game';
    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Components\Select::make('game_name')
                ->label('Pilih Game')
                ->options(function () {
                    $usedGames = GameConfiguration::pluck('game_name')->toArray();
                    return Game::whereNotIn('title', $usedGames)
                        ->pluck('title', 'title')
                        ->toArray();
                })
                ->searchable()
                ->required(),

            Components\CheckboxList::make('required_inputs')
                ->label('Required Inputs')
                ->options([
                    'id' => 'ID Akun',
                    'server' => 'Server',
                ])
                ->columns(3)
                ->helperText('Centang hanya jika ID / Server memang wajib. Kalau tidak, kosongkan.')
                ->nullable(),

            Components\Repeater::make('input_fields')
                ->label('Input Fields')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Input (unik)')
                        ->placeholder('misal: uid, hero, catatan, zone')
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(fn($set, $state) => $set('name', strtolower($state))) // langsung ubah saat diketik
                        ->dehydrateStateUsing(fn($state) => strtolower($state)),

                    TextInput::make('label')
                        ->label('Label yang ditampilkan')
                        ->placeholder('misal: Masukkan UID Player')
                        ->required(),

                    TextInput::make('placeholder')
                        ->label('Placeholder')
                        ->placeholder('misal: Contoh: 123456789')
                        ->required(),

                    Components\Select::make('type')
                        ->label('Tipe Input')
                        ->options([
                            'text'     => 'Text',
                            'number'   => 'Number',
                            'email'    => 'Email',
                            'password' => 'Password',
                            'select'   => 'Select',
                        ])
                        ->default('text')
                        ->required(),
                ])
                ->columns(2)
                ->collapsed()
                ->maxItems(10),

            Components\Repeater::make('options')
                ->label('Opsi Server')
                ->schema([
                    TextInput::make('label')->label('Nama Server')->required(),
                    TextInput::make('value')->label('Value Server')->required(),
                ])
                ->collapsed(),

            Components\Textarea::make('guide_text')
                ->label('Panduan (opsional)')
                ->columnSpanFull(),

            FileUpload::make('guide_image')
                ->label('Gambar Panduan')
                ->disk('public')
                ->directory('panduan')
                ->image(),

            Components\Select::make('code_validation_nickname')
                ->label('Validasi Nickname')
                ->options(function () {

                    return Cache::remember('game_validation_list', 3600, function () {

                        try {
                            $url = url('/api/prevalidate/games');

                            $res = Http::timeout(5)->get($url);

                            $data = $res->json('result') ?? [];

                            return collect($data)
                                ->filter(fn($item) => isset($item['name'], $item['slug']))
                                ->filter(fn($item) => !str_starts_with($item['name'], '!'))
                                ->mapWithKeys(fn($item) => [
                                    $item['slug'] => $item['name']
                                ])
                                ->toArray();
                        } catch (\Exception $e) {
                            return [];
                        }
                    });
                })
                ->searchable()
                ->nullable()
                ->live(), // 🔥 WAJIB

            Placeholder::make('zone_preview')
                ->label('Daftar Zone (API)')
                ->content(function ($get) {

                    $slug = $get('code_validation_nickname');

                    if (!$slug) {
                        return 'Pilih validasi nickname dulu';
                    }

                    try {
                        // 🔥 langsung hit zones (tanpa cache dulu biar reaktif)
                        $res = \Illuminate\Support\Facades\Http::timeout(5)
                            ->get(url("/api/prevalidate/zones?slug={$slug}"));

                        $zones = $res->json('result') ?? [];

                        if (empty($zones)) {
                            return 'Game ini tidak memiliki zone';
                        }

                        return collect($zones)->map(
                            fn($z) =>
                            "{$z['name']} ({$z['zoneId']})"
                        )->implode(', ');
                    } catch (\Exception $e) {
                        return 'Gagal ambil zone';
                    }
                })
                ->visible(fn($get) => filled($get('code_validation_nickname')))
                ->reactive()
                ->dehydrated(false),

            Components\Select::make('status_validation_nickname')
                ->label('Status Validasi Nickname')
                ->options([
                    'Yes' => 'Yes',
                    'No'  => 'No',
                ])
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('guide_image'),
                Tables\Columns\TextColumn::make('game_name')->searchable(),
                Tables\Columns\TextColumn::make('required_inputs')->searchable(),
                Tables\Columns\TextColumn::make('options')->searchable(),
                Tables\Columns\TextColumn::make('code_validation_nickname')->searchable(),
                Tables\Columns\TextColumn::make('status_validation_nickname'),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),

                // ✅ Tambahan tombol COPY
                Tables\Actions\Action::make('copy')
                    ->label('Copy')
                    ->icon('heroicon-o-clipboard')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn(GameConfiguration $record) => !is_null($record->game_name))
                    ->action(function (GameConfiguration $record, $livewire) {
                        $new = $record->replicate();
                        $new->game_name = $record->game_name . ' (Copy)';
                        $new->created_at = now();
                        $new->updated_at = now();
                        $new->save();

                        \Filament\Notifications\Notification::make()
                            ->title('Konfigurasi berhasil disalin!')
                            ->body('Salinan baru berhasil dibuat. Silakan ubah nama game jika diperlukan.')
                            ->success()
                            ->send();

                        $livewire->redirect("/admin/game-configurations/{$new->id}/edit");
                    }),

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
            'index'  => Pages\ListGameConfigurations::route('/'),
            'create' => Pages\CreateGameConfiguration::route('/create'),
            'edit'   => Pages\EditGameConfiguration::route('/{record}/edit'),
        ];
    }
}

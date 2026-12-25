<?php

namespace App\Filament\Pages\Settings;

use Closure;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\ColorPicker;
use Illuminate\Support\HtmlString;
use Outerweb\FilamentSettings\Filament\Pages\Settings as BaseSettings;
use Illuminate\Support\Facades\Storage;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Actions\Action;
use Illuminate\Support\Facades\Mail;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Support\Facades\Http;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Actions;



class Settings extends BaseSettings
{
    protected static ?string $navigationGroup = 'Manajemen Website';

    public function mount(): void
    {
        set_time_limit(0);
        parent::mount();
    }

    public function save(): void
    {
        set_time_limit(0);
        parent::save();
    }

    public function schema(): array|Closure
    {
        return [
            Tabs::make('Settings')
                ->schema([
                    Tabs\Tab::make('General')
                        ->schema([
                            TextInput::make('general.title')
                                ->required(),

                            FileUpload::make('general.logo')
                                ->label('Upload Logo')
                                ->image()
                                ->disk('public')
                                ->directory('logo')
                                ->helperText('Unggah logo untuk website Anda'),
                            FileUpload::make('general.favicon')
                                ->label('Upload Favicon')
                                ->image()
                                ->disk('public')
                                ->directory('favicon')
                                ->helperText('Unggah favicon untuk website Anda'),
                            FileUpload::make('general.coin_image')
                                ->label('Upload Image Coin')
                                ->image()
                                ->disk('public')
                                ->directory('coin')
                                ->helperText('Unggah gambar coin untuk ditampilkan di halaman order'),



                            FileUpload::make('general.background_body_image')
                                ->label('Background Body Website')
                                ->image()
                                ->disk('public')
                                ->directory('background')
                                ->visibility('public')
                                ->imageEditor()
                                ->helperText('Background utama website (opsional, boleh kosong).'),

                            TextInput::make('general.order_prefix')
                                ->label('Kata Pertama Pada Order ID')
                                ->default('NVD')
                                ->helperText('Prefix custom untuk Order ID, contoh: NVD → NVDTRX270925101523842'),


                            Section::make('Title Populer')
                                ->schema([

                                    FileUpload::make('general.popular_icon')
                                        ->label('Icon Popular')
                                        ->image()
                                        ->disk('public')
                                        ->directory('popular')
                                        ->visibility('public')
                                        ->imageEditor()
                                        ->helperText('Icon kecil di sebelah title popular (rekomendasi 56x56 atau GIF).'),

                                    TextInput::make('general.popular_title_id')
                                        ->label('Title (Bahasa Indonesia)')
                                        ->default('POPULER SEKARANG!')
                                        ->required(),

                                    TextInput::make('general.popular_title_en')
                                        ->label('Title (English)')
                                        ->default('POPULAR NOW!')
                                        ->required(),
                                ])
                                ->columns(2)
                                ->extraAttributes(['class' => 'border rounded-lg p-4']),

                            Section::make('Subtitle Populer')
                                ->schema([
                                    Textarea::make('general.popular_subtitle_id')
                                        ->label('Subtitle (Bahasa Indonesia)')
                                        ->default('Berikut adalah beberapa produk yang paling populer saat ini.')
                                        ->rows(2)
                                        ->required(),

                                    Textarea::make('general.popular_subtitle_en')
                                        ->label('Subtitle (English)')
                                        ->default('Here are some of the most popular products at the moment.')
                                        ->rows(2)
                                        ->required(),
                                ])
                                ->columns(2)
                                ->extraAttributes(['class' => 'border rounded-lg p-4']),

                            Section::make('Maintenance Mode')
                                ->description('Aktifkan jika website sedang dalam perbaikan.')
                                ->schema([

                                    Toggle::make('maintenance.isMaintenance')
                                        ->label('Aktifkan Maintenance Mode')
                                        ->default(false)
                                        ->helperText('Jika aktif, frontend akan menampilkan halaman maintenance.'),

                                    Textarea::make('maintenance.message')
                                        ->label('Pesan Maintenance')
                                        ->default('Saat ini kami sedang melakukan maintenance. Mohon kembali lagi nanti.')
                                        ->rows(3)
                                        ->required()
                                        ->helperText('Pesan yang akan ditampilkan di halaman maintenance.'),

                                ])
                                ->columns(2)
                                ->extraAttributes(['class' => 'border rounded-lg p-4']),

                            Toggle::make('general.show_category_all')
                                ->label('Tampilkan Button "Semua"')
                                ->default(true)
                                ->helperText('Menampilkan tombol Semua pada filter kategori game'),


                            Radio::make('general.ui_effect')
                                ->label('Tampilan Popular')
                                ->options([
                                    0 => 'Tanpa Efek',
                                    1 => 'Efek Salju',
                                    2 => 'Efek Meteor',
                                ])
                                ->default(0)
                                ->inline()
                                ->helperText('Pilih efek animasi latar.'),
                            Radio::make('general.popular_style')
                                ->label('Tampilan Popular')
                                ->options([
                                    0 => 'Tampilan 1',
                                    1 => 'Tampilan 2',
                                    2 => 'Tampilan 3',
                                ])
                                ->default(0)
                                ->inline(),

                            Radio::make('general.game_list_style')
                                ->label('Tampilan Game List')
                                ->options([
                                    0 => 'Tampilan 1',
                                    1 => 'Tampilan 2',
                                    2 => 'Tampilan 3',
                                ])
                                ->default(0)
                                ->inline(),

                            Radio::make('general.product_variant_style')
                                ->label('Tampilan Varian Produk')
                                ->options([
                                    0 => 'Tampilan Tab Kategori',
                                    1 => 'Tampilan List per Kategori',
                                ])
                                ->default(0)
                                ->inline(),
                            Radio::make('general.show_leaderboard')
                                ->label('Leaderboard')
                                ->options([
                                    1 => 'Tampilkan',
                                    0 => 'Sembunyikan',
                                ])
                                ->default(1)
                                ->inline(),

                            Radio::make('general.show_last_transactions')
                                ->label('10 Transaksi Terakhir')
                                ->options([
                                    1 => 'Tampilkan',
                                    0 => 'Sembunyikan',
                                ])
                                ->default(1)
                                ->inline(),

                            Radio::make('general.show_stock_amount')
                                ->label('Tampilan Stok Produk')
                                ->options([
                                    1 => 'Tampilkan',
                                    0 => 'Sembunyikan',
                                ])
                                ->default(1)
                                ->inline()
                                ->helperText('Sembunyikan jumlah stok di halaman order. Stok yang sudah habis (Out of Stock) tetap selalu ditampilkan.'),

                        ]),

                    Tabs\Tab::make('Theme')
                        ->icon('heroicon-o-paint-brush')
                        ->schema([

                            /*
        |--------------------------------------------------------------------------
        | PRIMARY COLORS (USED BY FRONTEND)
        |--------------------------------------------------------------------------
        */

                            Section::make('🎨 Main Colors')
                                ->description('3 warna khas brand website. Digunakan untuk elemen-elemen khusus seperti badge, highlight, dan aksen.')
                                ->schema([

                                    Grid::make(3)->schema([

                                        ColorPicker::make('general.warna.1')
                                            ->label('My Color 1')
                                            ->helperText('Warna brand utama — badge kategori, label promo, highlight utama.'),

                                        ColorPicker::make('general.warna.2')
                                            ->label('My Color 2')
                                            ->helperText('Warna brand sekunder — elemen pendukung, border aktif, ikon.'),

                                        ColorPicker::make('general.warna.3')
                                            ->label('My Color 3')
                                            ->helperText('Warna aksen/hover — efek hover pada card game, ring fokus.'),

                                    ])
                                ]),



                            Actions::make([

                                Action::make('preset_default')
                                    ->label('Default')
                                    ->color('gray')
                                    ->action(function (Set $set) {

                                        // DARK (Default Gray/Zinc)
                                        $set('theme.dark.background', '#18181b');
                                        $set('theme.dark.foreground', '#fafafa');
                                        $set('theme.dark.card', '#09090b');
                                        $set('theme.dark.card_foreground', '#fafafa');
                                        $set('theme.dark.popover', '#09090b');
                                        $set('theme.dark.popover_foreground', '#fafafa');
                                        $set('theme.dark.primary', '#fafafa');
                                        $set('theme.dark.primary_foreground', '#18181b');
                                        $set('theme.dark.secondary', '#27272a');
                                        $set('theme.dark.secondary_foreground', '#fafafa');
                                        $set('theme.dark.muted', '#27272a');
                                        $set('theme.dark.muted_foreground', '#a1a1aa');
                                        $set('theme.dark.accent', '#27272a');
                                        $set('theme.dark.accent_foreground', '#fafafa');
                                        $set('theme.dark.destructive', '#7f1d1d');
                                        $set('theme.dark.destructive_foreground', '#fafafa');
                                        $set('theme.dark.border', '#27272a');
                                        $set('theme.dark.input', '#27272a');
                                        $set('theme.dark.ring', '#d4d4d8');
                                    }),

                                Action::make('preset_rose')
                                    ->label('Elegant Rose')
                                    ->color('danger')
                                    ->action(function (Set $set) {

                                        // ROOT
                                        $set('theme.root.background', '#212121');
                                        $set('theme.root.foreground', '#efefeb');
                                        $set('theme.root.card', '#212121');
                                        $set('theme.root.card_foreground', '#efefeb');
                                        $set('theme.root.popover', '#161618');
                                        $set('theme.root.popover_foreground', '#efefeb');
                                        $set('theme.root.primary', '#f839a0');
                                        $set('theme.root.primary_foreground', '#ffffff');
                                        $set('theme.root.secondary', '#212121');
                                        $set('theme.root.secondary_foreground', '#efefeb');
                                        $set('theme.root.muted', '#161618');
                                        $set('theme.root.muted_foreground', '#efefeb');
                                        $set('theme.root.accent', '#212121');
                                        $set('theme.root.accent_foreground', '#efefeb');
                                        $set('theme.root.destructive', '#ef4444');
                                        $set('theme.root.destructive_foreground', '#f9cdcd');
                                        $set('theme.root.border', '#212121');
                                        $set('theme.root.input', '#424242');
                                        $set('theme.root.ring', '#f839a0');

                                        // DARK
                                        $set('theme.dark.background', '#121212');
                                        $set('theme.dark.foreground', '#efefeb');
                                        $set('theme.dark.card', '#1e1e1e');
                                        $set('theme.dark.card_foreground', '#efefeb');
                                        $set('theme.dark.popover', '#1a1a1a');
                                        $set('theme.dark.popover_foreground', '#efefeb');
                                        $set('theme.dark.primary', '#f839a0');
                                        $set('theme.dark.primary_foreground', '#ffffff');
                                        $set('theme.dark.secondary', '#1e1e1e');
                                        $set('theme.dark.secondary_foreground', '#efefeb');
                                        $set('theme.dark.muted', '#18181b');
                                        $set('theme.dark.muted_foreground', '#d4d4d4');
                                        $set('theme.dark.accent', '#27272a');
                                        $set('theme.dark.accent_foreground', '#efefeb');
                                        $set('theme.dark.destructive', '#ef4444');
                                        $set('theme.dark.destructive_foreground', '#ffffff');
                                        $set('theme.dark.border', '#27272a');
                                        $set('theme.dark.input', '#3f3f46');
                                        $set('theme.dark.ring', '#f839a0');
                                    }),

                                Action::make('preset_deep_emerald')
                                    ->label('Deep Emerald')
                                    ->color('success')
                                    ->action(function (Set $set) {

                                        // MAIN COLORS
                                        $set('general.warna.1', '#134e4a');
                                        $set('general.warna.2', '#0f766e');
                                        $set('general.warna.3', '#065f46');

                                        /*
        |----------------------------------
        | ROOT (LIGHT)
        |----------------------------------
        */

                                        $set('theme.root.background', '#f0fdfa');
                                        $set('theme.root.foreground', '#022c22');

                                        $set('theme.root.card', '#ffffff');
                                        $set('theme.root.card_foreground', '#022c22');

                                        $set('theme.root.popover', '#ecfdf5');
                                        $set('theme.root.popover_foreground', '#022c22');

                                        $set('theme.root.primary', '#134e4a');
                                        $set('theme.root.primary_foreground', '#ffffff');

                                        $set('theme.root.secondary', '#ccfbf1');
                                        $set('theme.root.secondary_foreground', '#134e4a');

                                        $set('theme.root.muted', '#f0fdfa');
                                        $set('theme.root.muted_foreground', '#115e59');

                                        $set('theme.root.accent', '#99f6e4');
                                        $set('theme.root.accent_foreground', '#134e4a');

                                        $set('theme.root.destructive', '#ef4444');
                                        $set('theme.root.destructive_foreground', '#ffffff');

                                        $set('theme.root.border', '#a7f3d0');
                                        $set('theme.root.input', '#ecfdf5');
                                        $set('theme.root.ring', '#134e4a');

                                        /*
        |----------------------------------
        | DARK
        |----------------------------------
        */

                                        $set('theme.dark.background', '#020617');
                                        $set('theme.dark.foreground', '#d1fae5');

                                        $set('theme.dark.card', '#022c22');
                                        $set('theme.dark.card_foreground', '#ecfdf5');

                                        $set('theme.dark.popover', '#022c22');
                                        $set('theme.dark.popover_foreground', '#ecfdf5');

                                        $set('theme.dark.primary', '#134e4a');
                                        $set('theme.dark.primary_foreground', '#ffffff');

                                        $set('theme.dark.secondary', '#065f46');
                                        $set('theme.dark.secondary_foreground', '#d1fae5');

                                        $set('theme.dark.muted', '#022c22');
                                        $set('theme.dark.muted_foreground', '#6ee7b7');

                                        $set('theme.dark.accent', '#0f766e');
                                        $set('theme.dark.accent_foreground', '#ffffff');

                                        $set('theme.dark.destructive', '#ef4444');
                                        $set('theme.dark.destructive_foreground', '#ffffff');

                                        $set('theme.dark.border', '#134e4a');
                                        $set('theme.dark.input', '#065f46');
                                        $set('theme.dark.ring', '#134e4a');
                                    }),

                                Action::make('preset_indigo')
                                    ->label('Royal Indigo')
                                    ->color('primary')
                                    ->action(function (Set $set) {

                                        $set('theme.root.background', '#0f172a');
                                        $set('theme.root.foreground', '#f8fafc');
                                        $set('theme.root.card', '#111827');
                                        $set('theme.root.card_foreground', '#f8fafc');
                                        $set('theme.root.popover', '#0f172a');
                                        $set('theme.root.popover_foreground', '#f8fafc');
                                        $set('theme.root.primary', '#6366f1');
                                        $set('theme.root.primary_foreground', '#ffffff');
                                        $set('theme.root.secondary', '#1e293b');
                                        $set('theme.root.secondary_foreground', '#f8fafc');
                                        $set('theme.root.muted', '#1e293b');
                                        $set('theme.root.muted_foreground', '#cbd5f5');
                                        $set('theme.root.accent', '#312e81');
                                        $set('theme.root.accent_foreground', '#ffffff');
                                        $set('theme.root.border', '#1e293b');
                                        $set('theme.root.input', '#334155');
                                        $set('theme.root.ring', '#6366f1');

                                        $set('theme.dark.background', '#020617');
                                        $set('theme.dark.foreground', '#e2e8f0');
                                        $set('theme.dark.card', '#020617');
                                        $set('theme.dark.card_foreground', '#f8fafc');
                                        $set('theme.dark.popover', '#020617');
                                        $set('theme.dark.popover_foreground', '#f8fafc');
                                        $set('theme.dark.primary', '#818cf8');
                                        $set('theme.dark.primary_foreground', '#ffffff');
                                        $set('theme.dark.secondary', '#1e293b');
                                        $set('theme.dark.secondary_foreground', '#e2e8f0');
                                        $set('theme.dark.muted', '#0f172a');
                                        $set('theme.dark.muted_foreground', '#94a3b8');
                                        $set('theme.dark.accent', '#1e1b4b');
                                        $set('theme.dark.accent_foreground', '#ffffff');
                                        $set('theme.dark.border', '#1e293b');
                                        $set('theme.dark.input', '#334155');
                                        $set('theme.dark.ring', '#818cf8');
                                    }),

                                Action::make('preset_white')
                                    ->label('Clean White')
                                    ->color('gray')
                                    ->action(function (Set $set) {

                                        // MAIN COLORS
                                        $set('general.warna.1', '#ec4899');
                                        $set('general.warna.2', '#f472b6');
                                        $set('general.warna.3', '#be185d');

                                        // ROOT (LIGHT)
                                        $set('theme.root.background', '#ffffff');
                                        $set('theme.root.foreground', '#111827');
                                        $set('theme.root.card', '#ffffff');
                                        $set('theme.root.card_foreground', '#111827');
                                        $set('theme.root.popover', '#f9fafb');
                                        $set('theme.root.popover_foreground', '#111827');

                                        $set('theme.root.primary', '#ec4899');
                                        $set('theme.root.primary_foreground', '#ffffff');

                                        $set('theme.root.secondary', '#fce7f3');
                                        $set('theme.root.secondary_foreground', '#831843');

                                        $set('theme.root.muted', '#fdf2f8');
                                        $set('theme.root.muted_foreground', '#6b7280');

                                        $set('theme.root.accent', '#fbcfe8');
                                        $set('theme.root.accent_foreground', '#831843');

                                        $set('theme.root.destructive', '#ef4444');
                                        $set('theme.root.destructive_foreground', '#ffffff');

                                        $set('theme.root.border', '#e5e7eb');
                                        $set('theme.root.input', '#f9fafb');
                                        $set('theme.root.ring', '#ec4899');

                                        // DARK
                                        $set('theme.dark.background', '#18181b');
                                        $set('theme.dark.foreground', '#fafafa');

                                        $set('theme.dark.card', '#27272a');
                                        $set('theme.dark.card_foreground', '#fafafa');

                                        $set('theme.dark.popover', '#3f3f46');
                                        $set('theme.dark.popover_foreground', '#fafafa');

                                        $set('theme.dark.primary', '#ec4899');
                                        $set('theme.dark.primary_foreground', '#ffffff');

                                        $set('theme.dark.secondary', '#3f3f46');
                                        $set('theme.dark.secondary_foreground', '#fafafa');

                                        $set('theme.dark.muted', '#27272a');
                                        $set('theme.dark.muted_foreground', '#a1a1aa');

                                        $set('theme.dark.accent', '#be185d');
                                        $set('theme.dark.accent_foreground', '#ffffff');

                                        $set('theme.dark.destructive', '#ef4444');
                                        $set('theme.dark.destructive_foreground', '#ffffff');

                                        $set('theme.dark.border', '#3f3f46');
                                        $set('theme.dark.input', '#52525b');
                                        $set('theme.dark.ring', '#ec4899');
                                    }),

                                Action::make('preset_emerald')
                                    ->label('Emerald Luxury')
                                    ->color('success')
                                    ->action(function (Set $set) {

                                        $set('theme.root.background', '#0b1f1a');
                                        $set('theme.root.foreground', '#ecfdf5');
                                        $set('theme.root.card', '#0f2a23');
                                        $set('theme.root.card_foreground', '#ecfdf5');
                                        $set('theme.root.popover', '#0f2a23');
                                        $set('theme.root.popover_foreground', '#ecfdf5');
                                        $set('theme.root.primary', '#10b981');
                                        $set('theme.root.primary_foreground', '#ffffff');
                                        $set('theme.root.secondary', '#134e4a');
                                        $set('theme.root.secondary_foreground', '#ecfdf5');
                                        $set('theme.root.muted', '#022c22');
                                        $set('theme.root.muted_foreground', '#a7f3d0');
                                        $set('theme.root.accent', '#065f46');
                                        $set('theme.root.accent_foreground', '#ffffff');
                                        $set('theme.root.border', '#134e4a');
                                        $set('theme.root.input', '#064e3b');
                                        $set('theme.root.ring', '#10b981');

                                        $set('theme.dark.background', '#020617');
                                        $set('theme.dark.foreground', '#d1fae5');
                                        $set('theme.dark.card', '#022c22');
                                        $set('theme.dark.card_foreground', '#ecfdf5');
                                        $set('theme.dark.popover', '#022c22');
                                        $set('theme.dark.popover_foreground', '#ecfdf5');
                                        $set('theme.dark.primary', '#10b981');
                                        $set('theme.dark.primary_foreground', '#ffffff');
                                        $set('theme.dark.secondary', '#134e4a');
                                        $set('theme.dark.secondary_foreground', '#d1fae5');
                                        $set('theme.dark.muted', '#022c22');
                                        $set('theme.dark.muted_foreground', '#6ee7b7');
                                        $set('theme.dark.accent', '#065f46');
                                        $set('theme.dark.accent_foreground', '#ffffff');
                                        $set('theme.dark.border', '#134e4a');
                                        $set('theme.dark.input', '#065f46');
                                        $set('theme.dark.ring', '#10b981');
                                    }),

                            ])->columnSpanFull(),



                            /*
        |--------------------------------------------------------------------------
        | DARK MODE
        |--------------------------------------------------------------------------
        */

                            Section::make('🖌️ Custom Theme Colors')
                                ->description('Warna kustom untuk tema website. Klik preset di atas untuk mengisi otomatis, atau atur manual di bawah.')
                                ->schema([

                                    Grid::make(3)->schema([

                                        ColorPicker::make('theme.dark.background')
                                            ->label('Background')
                                            ->default('#212121')
                                            ->helperText('Warna latar belakang utama website.'),

                                        ColorPicker::make('theme.dark.foreground')
                                            ->label('Foreground')
                                            ->default('#efefeb')
                                            ->helperText('Warna teks utama di seluruh website.'),

                                        ColorPicker::make('theme.dark.card')
                                            ->label('Card')
                                            ->helperText('Warna latar card (produk, artikel, info box).'),

                                        ColorPicker::make('theme.dark.card_foreground')
                                            ->label('Card Foreground')
                                            ->helperText('Warna teks di dalam card.'),

                                        ColorPicker::make('theme.dark.popover')
                                            ->label('Popover')
                                            ->helperText('Warna latar popup/dropdown menu.'),

                                        ColorPicker::make('theme.dark.popover_foreground')
                                            ->label('Popover Foreground')
                                            ->helperText('Warna teks di dalam popup/dropdown.'),

                                        ColorPicker::make('theme.dark.primary')
                                            ->label('Primary')
                                            ->helperText('Warna tombol utama (Topup, Login, CTA).'),

                                        ColorPicker::make('theme.dark.primary_foreground')
                                            ->label('Primary Foreground')
                                            ->helperText('Warna teks di dalam tombol utama.'),

                                        ColorPicker::make('theme.dark.secondary')
                                            ->label('Secondary')
                                            ->helperText('Warna latar elemen sekunder (footer, sidebar, section).'),

                                        ColorPicker::make('theme.dark.secondary_foreground')
                                            ->label('Secondary Foreground')
                                            ->helperText('Warna teks di elemen sekunder.'),

                                        ColorPicker::make('theme.dark.muted')
                                            ->label('Muted')
                                            ->helperText('Warna latar elemen yang redup (skeleton, placeholder area).'),

                                        ColorPicker::make('theme.dark.muted_foreground')
                                            ->label('Muted Foreground')
                                            ->helperText('Warna teks redup (subtitle, tanggal, keterangan).'),

                                        ColorPicker::make('theme.dark.accent')
                                            ->label('Accent')
                                            ->helperText('Warna aksen saat hover menu/item navigasi.'),

                                        ColorPicker::make('theme.dark.accent_foreground')
                                            ->label('Accent Foreground')
                                            ->helperText('Warna teks saat hover menu/item navigasi.'),

                                        ColorPicker::make('theme.dark.destructive')
                                            ->label('Destructive')
                                            ->helperText('Warna untuk aksi berbahaya (hapus, error, logout).'),

                                        ColorPicker::make('theme.dark.destructive_foreground')
                                            ->label('Destructive Foreground')
                                            ->helperText('Warna teks di tombol hapus/error.'),

                                        ColorPicker::make('theme.dark.border')
                                            ->label('Border')
                                            ->helperText('Warna garis tepi (border card, divider, tabel).'),

                                        ColorPicker::make('theme.dark.input')
                                            ->label('Input')
                                            ->helperText('Warna border input form (kolom pencarian, form order).'),

                                        ColorPicker::make('theme.dark.ring')
                                            ->label('Ring')
                                            ->helperText('Warna ring fokus saat klik input/tombol.'),

                                        TextInput::make('theme.root.radius')
                                            ->label('Border Radius')
                                            ->default('0.5rem')
                                            ->helperText('Kelengkungan sudut elemen (0 = kotak, 1rem = bulat).'),

                                    ])
                                ]),

                            /*
        |--------------------------------------------------------------------------
        | GRADIENT BACKGROUND
        |--------------------------------------------------------------------------
        */

                            Section::make('Gradient Background')
                                ->description('Gradient background website.')
                                ->schema([

                                    Toggle::make('theme.gradient.active')
                                        ->label('Enable Gradient'),

                                    Select::make('theme.gradient.dir')
                                        ->label('Direction')
                                        ->options([
                                            'to top' => 'Top',
                                            'to bottom' => 'Bottom',
                                            'to left' => 'Left',
                                            'to right' => 'Right',
                                            'to top left' => 'Top Left',
                                            'to top right' => 'Top Right',
                                            'to bottom left' => 'Bottom Left',
                                            'to bottom right' => 'Bottom Right',
                                        ])
                                        ->default('to top left'),

                                    Grid::make(3)->schema([

                                        ColorPicker::make('theme.gradient.from.color')
                                            ->label('From Color')
                                            ->default('#121212'),

                                        TextInput::make('theme.gradient.from.stop')
                                            ->numeric()
                                            ->default(0),

                                        ColorPicker::make('theme.gradient.via.color')
                                            ->label('Via Color')
                                            ->default('#424242'),

                                        TextInput::make('theme.gradient.via.stop')
                                            ->numeric()
                                            ->default(50),

                                        ColorPicker::make('theme.gradient.to.color')
                                            ->label('To Color')
                                            ->default('#ce1276'),

                                        TextInput::make('theme.gradient.to.stop')
                                            ->numeric()
                                            ->default(100),

                                    ])
                                ])

                        ]),

                    Tabs\Tab::make('Region')
                        ->icon('heroicon-o-globe-alt')
                        ->visible(true)

                        ->schema([
                            Section::make('Pengaturan Region Backend')
                                ->description('Tentukan region utama backend yang sedang aktif.')
                                ->schema([
                                    Select::make('region.active_region')
                                        ->label('Region Aktif Backend')
                                        ->options([
                                            'ID' => '<div style="display:flex;align-items:center;gap:8px"><img src="https://flagcdn.com/24x18/id.png" width="24" height="18" style="border-radius:2px" /> Indonesia (IDR)</div>',
                                            'MY' => '<div style="display:flex;align-items:center;gap:8px"><img src="https://flagcdn.com/24x18/my.png" width="24" height="18" style="border-radius:2px" /> Malaysia (MYR)</div>',
                                            'SG' => '<div style="display:flex;align-items:center;gap:8px"><img src="https://flagcdn.com/24x18/sg.png" width="24" height="18" style="border-radius:2px" /> Singapore (SGD)</div>',
                                            'TH' => '<div style="display:flex;align-items:center;gap:8px"><img src="https://flagcdn.com/24x18/th.png" width="24" height="18" style="border-radius:2px" /> Thailand (THB)</div>',
                                            'PH' => '<div style="display:flex;align-items:center;gap:8px"><img src="https://flagcdn.com/24x18/ph.png" width="24" height="18" style="border-radius:2px" /> Philippines (PHP)</div>',
                                            'VN' => '<div style="display:flex;align-items:center;gap:8px"><img src="https://flagcdn.com/24x18/vn.png" width="24" height="18" style="border-radius:2px" /> Vietnam (VND)</div>',
                                        ])
                                        ->allowHtml()
                                        ->searchable()
                                        ->default('ID')
                                        ->required()
                                        ->helperText('Region aktif akan menentukan mata uang default backend, misal ID untuk IDR atau MY untuk MYR'),

                                    Repeater::make('region.data')
                                        ->label('Daftar Region')
                                        ->default([
                                            [
                                                'code' => 'ID',
                                                'name' => 'Indonesia (IDR)',
                                                'currency' => 'IDR',
                                                'exchange_rate' => 1,
                                                'language' => ['id', 'en'],
                                            ],
                                            [
                                                'code' => 'MY',
                                                'name' => 'Malaysia (MYR)',
                                                'currency' => 'MYR',
                                                'exchange_rate' => 3500,
                                                'language' => ['id', 'en'],
                                            ],
                                        ])
                                        ->schema([
                                            Select::make('code')
                                                ->label('Kode Negara')
                                                ->options(
                                                    collect([
                                                        ['code' => 'ID', 'name' => 'Indonesia', 'currency' => 'IDR'],
                                                        ['code' => 'MY', 'name' => 'Malaysia', 'currency' => 'MYR'],
                                                        ['code' => 'SG', 'name' => 'Singapore', 'currency' => 'SGD'],
                                                        ['code' => 'TH', 'name' => 'Thailand', 'currency' => 'THB'],
                                                        ['code' => 'PH', 'name' => 'Philippines', 'currency' => 'PHP'],
                                                        ['code' => 'VN', 'name' => 'Vietnam', 'currency' => 'VND'],
                                                        ['code' => 'BN', 'name' => 'Brunei', 'currency' => 'BND'],
                                                        ['code' => 'MM', 'name' => 'Myanmar', 'currency' => 'MMK'],
                                                        ['code' => 'KH', 'name' => 'Cambodia', 'currency' => 'KHR'],
                                                        ['code' => 'LA', 'name' => 'Laos', 'currency' => 'LAK'],
                                                        ['code' => 'TW', 'name' => 'Taiwan', 'currency' => 'TWD'],
                                                        ['code' => 'HK', 'name' => 'Hong Kong', 'currency' => 'HKD'],
                                                        ['code' => 'JP', 'name' => 'Japan', 'currency' => 'JPY'],
                                                        ['code' => 'KR', 'name' => 'South Korea', 'currency' => 'KRW'],
                                                        ['code' => 'CN', 'name' => 'China', 'currency' => 'CNY'],
                                                        ['code' => 'IN', 'name' => 'India', 'currency' => 'INR'],
                                                        ['code' => 'BD', 'name' => 'Bangladesh', 'currency' => 'BDT'],
                                                        ['code' => 'PK', 'name' => 'Pakistan', 'currency' => 'PKR'],
                                                        ['code' => 'LK', 'name' => 'Sri Lanka', 'currency' => 'LKR'],
                                                        ['code' => 'NP', 'name' => 'Nepal', 'currency' => 'NPR'],
                                                        ['code' => 'AE', 'name' => 'UAE', 'currency' => 'AED'],
                                                        ['code' => 'SA', 'name' => 'Saudi Arabia', 'currency' => 'SAR'],
                                                        ['code' => 'QA', 'name' => 'Qatar', 'currency' => 'QAR'],
                                                        ['code' => 'KW', 'name' => 'Kuwait', 'currency' => 'KWD'],
                                                        ['code' => 'BH', 'name' => 'Bahrain', 'currency' => 'BHD'],
                                                        ['code' => 'OM', 'name' => 'Oman', 'currency' => 'OMR'],
                                                        ['code' => 'TR', 'name' => 'Turkey', 'currency' => 'TRY'],
                                                        ['code' => 'EG', 'name' => 'Egypt', 'currency' => 'EGP'],
                                                        ['code' => 'NG', 'name' => 'Nigeria', 'currency' => 'NGN'],
                                                        ['code' => 'ZA', 'name' => 'South Africa', 'currency' => 'ZAR'],
                                                        ['code' => 'KE', 'name' => 'Kenya', 'currency' => 'KES'],
                                                        ['code' => 'US', 'name' => 'United States', 'currency' => 'USD'],
                                                        ['code' => 'GB', 'name' => 'United Kingdom', 'currency' => 'GBP'],
                                                        ['code' => 'AU', 'name' => 'Australia', 'currency' => 'AUD'],
                                                        ['code' => 'NZ', 'name' => 'New Zealand', 'currency' => 'NZD'],
                                                        ['code' => 'BR', 'name' => 'Brazil', 'currency' => 'BRL'],
                                                        ['code' => 'MX', 'name' => 'Mexico', 'currency' => 'MXN'],
                                                        ['code' => 'RU', 'name' => 'Russia', 'currency' => 'RUB'],
                                                        ['code' => 'EU', 'name' => 'Europe (Euro)', 'currency' => 'EUR'],
                                                    ])->mapWithKeys(fn ($item) => [
                                                        $item['code'] => '<div style="display:flex;align-items:center;gap:8px"><img src="https://flagcdn.com/24x18/' . strtolower($item['code']) . '.png" width="24" height="18" style="border-radius:2px;object-fit:cover" /> ' . $item['name'] . ' (' . $item['currency'] . ')</div>',
                                                    ])->toArray()
                                                )
                                                ->allowHtml()
                                                ->searchable()
                                                ->required()
                                                ->reactive()
                                                ->afterStateUpdated(function ($state, callable $set) {
                                                    $countries = collect([
                                                        ['code' => 'ID', 'name' => 'Indonesia', 'currency' => 'IDR'],
                                                        ['code' => 'MY', 'name' => 'Malaysia', 'currency' => 'MYR'],
                                                        ['code' => 'SG', 'name' => 'Singapore', 'currency' => 'SGD'],
                                                        ['code' => 'TH', 'name' => 'Thailand', 'currency' => 'THB'],
                                                        ['code' => 'PH', 'name' => 'Philippines', 'currency' => 'PHP'],
                                                        ['code' => 'VN', 'name' => 'Vietnam', 'currency' => 'VND'],
                                                        ['code' => 'BN', 'name' => 'Brunei', 'currency' => 'BND'],
                                                        ['code' => 'MM', 'name' => 'Myanmar', 'currency' => 'MMK'],
                                                        ['code' => 'KH', 'name' => 'Cambodia', 'currency' => 'KHR'],
                                                        ['code' => 'LA', 'name' => 'Laos', 'currency' => 'LAK'],
                                                        ['code' => 'TW', 'name' => 'Taiwan', 'currency' => 'TWD'],
                                                        ['code' => 'HK', 'name' => 'Hong Kong', 'currency' => 'HKD'],
                                                        ['code' => 'JP', 'name' => 'Japan', 'currency' => 'JPY'],
                                                        ['code' => 'KR', 'name' => 'South Korea', 'currency' => 'KRW'],
                                                        ['code' => 'CN', 'name' => 'China', 'currency' => 'CNY'],
                                                        ['code' => 'IN', 'name' => 'India', 'currency' => 'INR'],
                                                        ['code' => 'BD', 'name' => 'Bangladesh', 'currency' => 'BDT'],
                                                        ['code' => 'PK', 'name' => 'Pakistan', 'currency' => 'PKR'],
                                                        ['code' => 'LK', 'name' => 'Sri Lanka', 'currency' => 'LKR'],
                                                        ['code' => 'NP', 'name' => 'Nepal', 'currency' => 'NPR'],
                                                        ['code' => 'AE', 'name' => 'UAE', 'currency' => 'AED'],
                                                        ['code' => 'SA', 'name' => 'Saudi Arabia', 'currency' => 'SAR'],
                                                        ['code' => 'QA', 'name' => 'Qatar', 'currency' => 'QAR'],
                                                        ['code' => 'KW', 'name' => 'Kuwait', 'currency' => 'KWD'],
                                                        ['code' => 'BH', 'name' => 'Bahrain', 'currency' => 'BHD'],
                                                        ['code' => 'OM', 'name' => 'Oman', 'currency' => 'OMR'],
                                                        ['code' => 'TR', 'name' => 'Turkey', 'currency' => 'TRY'],
                                                        ['code' => 'EG', 'name' => 'Egypt', 'currency' => 'EGP'],
                                                        ['code' => 'NG', 'name' => 'Nigeria', 'currency' => 'NGN'],
                                                        ['code' => 'ZA', 'name' => 'South Africa', 'currency' => 'ZAR'],
                                                        ['code' => 'KE', 'name' => 'Kenya', 'currency' => 'KES'],
                                                        ['code' => 'US', 'name' => 'United States', 'currency' => 'USD'],
                                                        ['code' => 'GB', 'name' => 'United Kingdom', 'currency' => 'GBP'],
                                                        ['code' => 'AU', 'name' => 'Australia', 'currency' => 'AUD'],
                                                        ['code' => 'NZ', 'name' => 'New Zealand', 'currency' => 'NZD'],
                                                        ['code' => 'BR', 'name' => 'Brazil', 'currency' => 'BRL'],
                                                        ['code' => 'MX', 'name' => 'Mexico', 'currency' => 'MXN'],
                                                        ['code' => 'RU', 'name' => 'Russia', 'currency' => 'RUB'],
                                                        ['code' => 'EU', 'name' => 'Europe (Euro)', 'currency' => 'EUR'],
                                                    ]);

                                                    $found = $countries->firstWhere('code', $state);

                                                    if ($found) {
                                                        $set('name', $found['name'] . ' (' . $found['currency'] . ')');
                                                        $set('currency', $found['currency']);
                                                    }
                                                })
                                                ->helperText('Pilih negara — nama region & mata uang akan otomatis terisi'),

                                            TextInput::make('name')
                                                ->label('Nama Region')
                                                ->required()
                                                ->helperText('Otomatis terisi saat pilih negara, bisa diedit manual'),

                                            TextInput::make('currency')
                                                ->label('Mata Uang')
                                                ->required()
                                                ->helperText('Otomatis terisi saat pilih negara'),

                                            TextInput::make('exchange_rate')
                                                ->label('Kurs ke IDR')
                                                ->numeric()
                                                ->default(3500)
                                                ->helperText('Nilai tukar ke IDR. Misal 1 MYR = 3500 IDR. Isi 1 untuk IDR.')
                                                ->reactive(),

                                            Select::make('language')
                                                ->label('Bahasa yang Didukung')
                                                ->multiple()
                                                ->options([
                                                    'id' => 'Bahasa Indonesia',
                                                    'en' => 'English',
                                                ])
                                                ->default(['id', 'en']),
                                        ])
                                        ->columns(2)
                                        ->collapsible(),
                                ]),
                        ]),

                    Tabs\Tab::make('Background Title')
                        ->schema([
                            Grid::make(2)
                                ->schema([

                                    FileUpload::make('general.banner')
                                        ->label('Background Banner')
                                        ->image()
                                        ->disk('public')
                                        ->directory('background')
                                        ->helperText('Background Image Banner.'),

                                    FileUpload::make('general.banner_game')
                                        ->label('Background Banner Games')
                                        ->image()
                                        ->disk('public')
                                        ->directory('background')
                                        ->helperText('Background Image Banner Game Default.'),

                                    FileUpload::make('general.image_product')
                                        ->label('Background Produk')
                                        ->image()
                                        ->disk('public')
                                        ->directory('background')
                                        ->helperText('Background card produk di halaman top up.'),

                                    FileUpload::make('general.image_flashsale')
                                        ->label('Background Flash Sale')
                                        ->image()
                                        ->disk('public')
                                        ->directory('background')
                                        ->helperText('Background khusus untuk box Flash Sale.'),

                                    FileUpload::make('general.image_popular')
                                        ->label('Background Produk Populer')
                                        ->image()
                                        ->disk('public')
                                        ->directory('background')
                                        ->helperText('Background untuk kategori produk populer.'),

                                    FileUpload::make('general.background_title')
                                        ->label('Upload Gambar Background Title')
                                        ->image()
                                        ->disk('public')
                                        ->directory('footer')
                                        ->helperText('Gambar ini akan ditampilkan di bagian bawah footer website.'),

                                    FileUpload::make('general.footer_banner')
                                        ->label('Upload Gambar Footer')
                                        ->image()
                                        ->disk('public')
                                        ->directory('footer')
                                        ->helperText('Gambar ini akan ditampilkan di bagian bawah footer website.'),
                                ]),
                        ]),
                    Tabs\Tab::make('Seo')
                        ->schema([
                            TextInput::make('seo.title')
                                ->label('Meta Title')
                                ->required(),
                            Section::make('SEO (Multi Bahasa)')
                                ->schema([
                                    Textarea::make('seo_description_id')
                                        ->label('Meta Description (Bahasa Indonesia)')
                                        ->default('NVDSTORE INDONESIA, layanan top up game tercepat dan terpercaya.')
                                        ->rows(3)
                                        ->required(),

                                    Textarea::make('seo_description_en')
                                        ->label('Meta Description (English)')
                                        ->default('NVDSTORE INDONESIA, the fastest and most trusted game top-up service.')
                                        ->rows(3)
                                        ->required(),

                                    Textarea::make('seo_keywords_id')
                                        ->label('Meta Keywords (Bahasa Indonesia)')
                                        ->default('topup game, voucher, NVDSTORE, murah, cepat')
                                        ->rows(2)
                                        ->required(),

                                    Textarea::make('seo_keywords_en')
                                        ->label('Meta Keywords (English)')
                                        ->default('game topup, voucher, NVDSTORE, cheap, fast')
                                        ->rows(2)
                                        ->required(),
                                ])
                                ->columns(2)
                                ->extraAttributes(['class' => 'border rounded-lg p-4']),



                            Section::make('Google Tag / Analytics / Pixel')
                                ->schema([
                                    Grid::make(2)
                                        ->schema([
                                            TextInput::make('seo.gtm_id')
                                                ->label('Google Tag Manager ID')
                                                ->placeholder('contoh: GTM-XXXXXXX')
                                                ->maxLength(20)
                                                ->helperText(
                                                    fn() =>
                                                    new HtmlString(
                                                        'Dapatkan GTM ID di <a href="https://tagmanager.google.com/#/home" target="_blank" class="text-primary-600 underline">Google Tag Manager</a>'
                                                    )
                                                ),

                                            TextInput::make('seo.ga4_id')
                                                ->label('Google Analytics 4 Measurement ID')
                                                ->placeholder('G-XXXXXXXXXX')
                                                ->maxLength(30)
                                                ->helperText(
                                                    fn() =>
                                                    new HtmlString(
                                                        'Dapatkan GA4 ID di <a href="https://analytics.google.com/" target="_blank" class="text-primary-600 underline">Google Analytics</a>'
                                                    )
                                                ),

                                            TextInput::make('seo.meta_pixel_id')
                                                ->label('Meta Pixel ID')
                                                ->placeholder('contoh: 123456789012345')
                                                ->maxLength(30)
                                                ->helperText(
                                                    fn() =>
                                                    new HtmlString(
                                                        'Dapatkan Pixel ID di <a href="https://adsmanager.facebook.com/adsmanager/manage/campaigns" target="_blank" class="text-primary-600 underline">Meta Ads Manager</a>'
                                                    )
                                                ),

                                            Textarea::make('seo.gsc_verification')
                                                ->label('Google Search Console Verification Code')
                                                ->placeholder('contoh: xxxxxxxx')
                                                ->helperText(
                                                    fn() =>
                                                    new HtmlString(
                                                        'Dapatkan kode verifikasi di <a href="https://search.google.com/search-console/welcome" target="_blank" class="text-primary-600 underline">Google Search Console</a>'
                                                    )
                                                ),
                                        ]),
                                ])
                                ->extraAttributes(['class' => 'border rounded-lg p-4']),

                        ]),

                    Tabs\Tab::make('Floating Social Proof')
                        ->icon('heroicon-o-sparkles')
                        ->schema([

                            Section::make('Pengaturan Floating Social Proof')
                                ->description('Notifikasi transaksi yang tampil otomatis di website.')
                                ->schema([

                                    Toggle::make('social_proof.enabled')
                                        ->label('Aktifkan Floating Social Proof')
                                        ->default(true)
                                        ->helperText('Menampilkan notifikasi transaksi di halaman website.'),

                                    TextInput::make('social_proof.delay')
                                        ->label('Jeda Pergantian Notifikasi')
                                        ->numeric()
                                        ->default(6)
                                        ->minValue(3)
                                        ->maxValue(60)
                                        ->suffix('detik')
                                        ->required()
                                        ->helperText('Berapa detik sebelum notifikasi berikutnya muncul.'),

                                    TextInput::make('social_proof.limit')
                                        ->label('Jumlah Transaksi Ditampilkan')
                                        ->numeric()
                                        ->default(10)
                                        ->minValue(3)
                                        ->maxValue(20)
                                        ->required()
                                        ->helperText('Jumlah data transaksi yang diputar.'),

                                    TextInput::make('social_proof.days_range')
                                        ->label('Tampilkan Transaksi')
                                        ->numeric()
                                        ->default(0)
                                        ->minValue(0)
                                        ->maxValue(7)
                                        ->suffix('hari ke belakang')
                                        ->required()
                                        ->helperText('0 = hanya hari ini, 1 = kemarin, 2 = 2 hari terakhir'),

                                ])
                                ->columns(3)
                                ->extraAttributes(['class' => 'border rounded-lg p-4']),

                            Radio::make('contact.button_type')
                                ->label('Tipe Floating Button')
                                ->options([
                                    'image' => 'Gunakan Image',
                                    'icon'  => 'Gunakan Icon Button',
                                ])
                                ->default('image')
                                ->inline()
                                ->live(),

                            /*
        |--------------------------------------------------------------------------
        | IMAGE MODE
        |--------------------------------------------------------------------------
        */
                            FileUpload::make('contact.main_icon')
                                ->label('Upload Icon Floating')
                                ->image()
                                ->disk('public')
                                ->directory('contact/main')
                                ->visibility('public')
                                ->helperText('Ukuran rekomendasi 100x100')
                                ->visible(
                                    fn($get) =>
                                    $get('contact.button_type') === 'image'
                                ),

                            /*
        |--------------------------------------------------------------------------
        | ICON BUTTON MODE
        |--------------------------------------------------------------------------
        */
                            TextInput::make('contact.button_text')
                                ->label('Text Button')
                                ->default('Chat CS')
                                ->visible(
                                    fn($get) =>
                                    $get('contact.button_type') === 'icon'
                                ),

                            Select::make('contact.button_icon')
                                ->label('Icon Button')
                                ->options([
                                    'headset' => 'Headset',
                                    'chat' => 'Chat Bubble',
                                    'message-circle' => 'Message Circle',
                                ])
                                ->default('headset')
                                ->visible(
                                    fn($get) =>
                                    $get('contact.button_type') === 'icon'
                                ),

                            /*
        |--------------------------------------------------------------------------
        | CONTACT LIST
        |--------------------------------------------------------------------------
        */
                            Repeater::make('contact.list')
                                ->label('Daftar Kontak')
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Nama Kontak')
                                        ->required(),

                                    TextInput::make('url')
                                        ->label('URL')
                                        ->url()
                                        ->required(),
                                ])
                                ->columns(2)
                                ->collapsible()
                                ->reorderable()
                                ->default([])
                                ->createItemButtonLabel('Tambah Kontak')
                                ->helperText('Kontak yang muncul di dropdown'),
                        ]),

                    Tabs\Tab::make('Sosmed')
                        ->schema([
                            TextInput::make('sosmed.fb')
                                ->label('Facebook')
                                ->helperText('Isi hanya username, contoh: untuk https://www.facebook.com/nvdstore cukup isi nvdstore'),
                            TextInput::make('sosmed.ig')
                                ->label('Instagram')
                                ->helperText('Isi hanya username tanpa @, contoh: nvdstore'),

                            TextInput::make('sosmed.wa')
                                ->label('WhatsApp')
                                ->placeholder('6281234567890')
                                ->helperText('Gunakan format internasional tanpa +, contoh: 6281234567890'),

                            TextInput::make('sosmed.x')
                                ->label('X / Twitter')
                                ->helperText('Isi hanya username, contoh: nvdstore'),

                            TextInput::make('sosmed.yt')
                                ->label('YouTube')
                                ->helperText('Isi bagian URL setelah youtube.com/, contoh: channel/UCxxxxxx atau @nvdstore'),

                            TextInput::make('sosmed.tt')
                                ->label('TikTok')
                                ->helperText('Isi hanya username, contoh: @nvdstore'),

                            TextInput::make('sosmed.email')
                                ->label('Email')
                                ->email()
                                ->placeholder('admin@nvdstore.com')
                                ->helperText('Gunakan email aktif untuk kontak resmi'),

                            TextInput::make('sosmed.operational_hours')
                                ->label('Jam Operasional')
                                ->placeholder('08:00 - 23:00 WIB')
                                ->helperText('Contoh: 08:00 - 23:00 WIB atau Senin - Minggu 08:00 - 23:00'),

                            Textarea::make('sosmed.address')
                                ->label('Alamat Kantor / Toko')
                                ->rows(3)
                                ->helperText('Alamat ini akan ditampilkan di footer / halaman kontak'),
                        ]),
                    Tabs\Tab::make('Moogold')
                        ->visible(config('services.providers.moogold'))
                        ->schema([

                            TextInput::make('moogold.partner')
                                ->password()
                                ->revealable()
                                ->label('Partner ID'),

                            TextInput::make('moogold.secret')
                                ->password()
                                ->revealable()
                                ->label('Secret Key'),

                            TextInput::make('moogold.exchange_rate')
                                ->numeric()
                                ->label('Exchange Rate MYR to IDR (Modal)')
                                ->default(3500)
                                ->helperText('Kurs modal untuk konversi MYR ke IDR.'),

                            TextInput::make('moogold.profit_rate_guest')
                                ->numeric()
                                ->label('Kurs Profit Guest (MYR → IDR)')
                                ->helperText('Harga untuk user belum login. Kosong = sama dengan Basic'),

                            TextInput::make('moogold.profit_rate_basic')
                                ->numeric()
                                ->label('Kurs Profit Basic (MYR → IDR)')
                                ->helperText('Contoh: 4100 → harga jual Basic = MYR × 4100'),

                            TextInput::make('moogold.profit_rate_gold')
                                ->numeric()
                                ->label('Kurs Profit Gold (MYR → IDR)')
                                ->helperText('Contoh: 4050 → harga jual Gold = MYR × 4050'),

                            TextInput::make('moogold.profit_rate_platinum')
                                ->numeric()
                                ->label('Kurs Profit Platinum (MYR → IDR)')
                                ->helperText('Contoh: 4000 → harga jual Platinum = MYR × 4000'),

                            TextInput::make('moogold.profit_rate_reseller')
                                ->numeric()
                                ->label('Kurs Profit Reseller (MYR → IDR)')
                                ->helperText('Contoh: 3950 → harga jual Reseller = MYR × 3950'),
                        ]),

                    Tabs\Tab::make('Digiflazz seller')
                        ->visible(config('services.providers.digiflazzSeller'))
                        ->schema([
                            TextInput::make('digi.usernameseller')
                                ->password()
                                ->revealable(),
                            TextInput::make('digi.apikeyseller')
                                ->password()
                                ->revealable(),
                        ]),

                    Tabs\Tab::make('Digiflazz')
                        ->schema([
                            TextInput::make('digi.username')
                                ->password()
                                ->revealable(),
                            TextInput::make('digi.apikey')
                                ->password()
                                ->revealable(),
                            TextInput::make('digi.secret')
                                ->password()
                                ->revealable()
                                ->helperText('Webhook Payload URL : ' . env('APP_URL', 'http://example.com') . '/api/digiflazz/webhook'),
                            TextInput::make('digi.profit_guest')
                                ->label('Profit Guest (%)')
                                ->helperText('Harga untuk user belum login'),
                            TextInput::make('digi.profit')
                                ->label('Profit Basic'),
                            TextInput::make('digi.profit_gold'),
                            TextInput::make('digi.profit_platinum'),
                            TextInput::make('digi.profit_reseller')
                                ->label('Profit Reseller (%)'),
                        ]),

                    Tabs\Tab::make('Tokofrans')
                        ->visible(config('services.providers.tokofrans'))
                        ->schema([

                            TextInput::make('tokofrans.api_key')
                                ->label('API Key')
                                ->password()
                                ->revealable()
                                ->helperText(
                                    'Callback URL : ' .
                                        env('APP_URL', 'http://example.com') .
                                        '/api/tokofrans/callback'
                                ),

                            TextInput::make('tokofrans.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('tokofrans.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Biasa'),

                            TextInput::make('tokofrans.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Gold'),

                            TextInput::make('tokofrans.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Platinum'),

                            TextInput::make('tokofrans.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Reseller'),
                        ]),


                    Tabs\Tab::make('YIGAMES')
                        ->visible(config('services.providers.yigames'))
                        ->schema([
                            TextInput::make('yigames.api_key')
                                ->label('API Key')
                                ->password()
                                ->revealable(),

                            TextInput::make('yigames.secret_token')
                                ->label('Secret Token')
                                ->password()
                                ->revealable()
                                ->helperText('Callback URL : ' . env('APP_URL', 'http://example.com') . '/api/yigames/callback'),

                            TextInput::make('yigames.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('yigames.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Biasa'),

                            TextInput::make('yigames.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Gold'),

                            TextInput::make('yigames.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Platinum'),

                            TextInput::make('yigames.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Reseller'),
                        ]),

                    Tabs\Tab::make('UniPlay')
                        ->visible(config('services.providers.uniplay'))
                        ->schema([

                            TextInput::make('uniplay.api_key')
                                ->label('UniPlay API Key')
                                ->password()
                                ->revealable()
                                ->helperText('API Key UniPlay dari member page.'),

                            TextInput::make('uniplay.pincode')
                                ->label('UniPlay PIN Code')
                                ->password()
                                ->revealable()
                                ->helperText('PIN untuk Confirm Payment UniPlay.'),

                            TextInput::make('uniplay.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('uniplay.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Biasa (contoh: 5)'),


                            TextInput::make('uniplay.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Gold (contoh: 4)'),


                            TextInput::make('uniplay.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Platinum (contoh: 3)'),

                            TextInput::make('uniplay.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Reseller (contoh: 2)'),

                        ])
                        ->columns(2),



                    Tabs\Tab::make('VipReseller')
                        ->visible(config('services.providers.vipreseller'))
                        ->schema([
                            TextInput::make('vipreseller.api_id')
                                ->label('API ID')
                                ->password()
                                ->revealable(),

                            TextInput::make('vipreseller.api_key')
                                ->label('API Key')
                                ->password()
                                ->revealable()
                                ->helperText('Callback URL : ' . env('APP_URL', 'http://example.com') . '/api/vipreseller/callback'),

                            TextInput::make('vipreseller.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('vipreseller.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->helperText('Persentase keuntungan untuk user Biasa'),

                            TextInput::make('vipreseller.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->helperText('Persentase keuntungan untuk user Gold'),

                            TextInput::make('vipreseller.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->helperText('Persentase keuntungan untuk user Platinum'),

                            TextInput::make('vipreseller.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->helperText('Persentase keuntungan untuk user Reseller'),
                        ]),

                    Tabs\Tab::make('Mytopupku')
                        ->visible((bool) config('services.providers.mytopupku'))
                        ->icon('heroicon-o-rocket-launch')
                        ->schema([
                            TextInput::make('mytopupku.api_key')
                                ->label('API Key')
                                ->password()
                                ->revealable()
                                ->helperText('API Key (api_key) dari akun MYTOPUPKU Anda.'),

                            TextInput::make('mytopupku.x_api_key')
                                ->label('X-API-KEY (Header)')
                                ->password()
                                ->revealable()
                                ->helperText(
                                    'X-API-KEY header. Callback URL: ' .
                                    env('APP_URL', 'http://example.com') .
                                    '/api/mytopupku/callback'
                                ),

                            TextInput::make('mytopupku.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('mytopupku.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Biasa'),

                            TextInput::make('mytopupku.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Gold'),

                            TextInput::make('mytopupku.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Platinum'),

                            TextInput::make('mytopupku.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Reseller'),
                        ]),

                    Tabs\Tab::make('Tokovoucher')
                        ->visible(config('services.providers.tokovoucher'))
                        ->schema([
                            TextInput::make('tokovoucher.member_code')
                                ->label('Member Code')

                                ->password()
                                ->revealable()
                                ->helperText('Kode member Tokovoucher kamu, contoh: M250710ZGSP8064BC'),

                            TextInput::make('tokovoucher.secret_key')
                                ->label('Secret Key')

                                ->password()
                                ->revealable()
                                ->helperText('Secret key dari dashboard Tokovoucher (jaga kerahasiaan).'),

                            TextInput::make('tokovoucher.signature_default')
                                ->label('Signature Default')

                                ->password()
                                ->revealable()
                                ->helperText('Signature default dari halaman member area Tokovoucher.'),

                            Textarea::make('tokovoucher.callback_url')
                                ->label('Callback URL')
                                ->disabled()
                                ->default(env('APP_URL', 'http://example.com') . '/api/tokovoucher/callback')
                                ->helperText('URL webhook yang harus diatur di member area Tokovoucher.'),

                            TextInput::make('tokovoucher.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('tokovoucher.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Biasa (misal: 5)'),

                            TextInput::make('tokovoucher.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Gold (misal: 4)'),

                            TextInput::make('tokovoucher.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Platinum (misal: 3)'),

                            TextInput::make('tokovoucher.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Reseller (misal: 2)'),
                        ]),
                    Tabs\Tab::make('BOSTGAME')
                        ->visible(config('services.providers.bostgame'))
                        ->schema([
                            TextInput::make('bostgame.api_key')
                                ->label('API Key')
                                ->password()
                                ->revealable()
                                ->helperText('Callback URL : ' . env('APP_URL', 'http://example.com') . '/api/bostgame/callback'),

                            TextInput::make('bostgame.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('bostgame.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Biasa'),

                            TextInput::make('bostgame.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Gold'),

                            TextInput::make('bostgame.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Platinum'),

                            TextInput::make('bostgame.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Reseller'),
                        ]),

                    Tabs\Tab::make('NVDSTORE')
                        ->visible(config('services.providers.nvdstore'))
                        ->schema([
                            TextInput::make('nvdstore.base_url')
                                ->label('Base URL API')
                                ->default('https://api.nvdstore.com/api/v2')
                                ->helperText('Default: https://api.nvdstore.com/api/v2'),

                            TextInput::make('nvdstore.user_api_key')
                                ->label('User API Key')
                                ->password()
                                ->revealable(),

                            TextInput::make('nvdstore.global_api_key')
                                ->label('Global API Key')
                                ->password()
                                ->revealable()
                                ->helperText('Callback URL : ' . env('APP_URL', 'http://example.com') . '/api/nvdstore/callback'),

                            TextInput::make('nvdstore.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('nvdstore.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Biasa'),

                            TextInput::make('nvdstore.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Gold'),

                            TextInput::make('nvdstore.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Platinum'),

                            TextInput::make('nvdstore.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Reseller'),
                        ]),


                    Tabs\Tab::make('ExcellStore')
                        ->visible(config('services.providers.excellstore'))
                        ->schema([
                            TextInput::make('excellstore.api_key')
                                ->label('API Key')
                                ->password()
                                ->revealable()
                                ->helperText('Callback URL : ' . env('APP_URL', 'http://example.com') . '/api/excellstore/callback'),

                            TextInput::make('excellstore.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('excellstore.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Biasa'),

                            TextInput::make('excellstore.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Gold'),

                            TextInput::make('excellstore.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Platinum'),

                             TextInput::make('excellstore.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Reseller'),
                        ]),

                    // ===================== GAMEZONE SHOP =====================
                    Tabs\Tab::make('GamezoneShop')
                        ->visible(config('services.providers.gamezone'))
                        ->schema([
                            TextInput::make('gamezone.apikey')
                                ->label('API Key')
                                ->password()
                                ->revealable()
                                ->helperText(
                                    'Callback URL (opsional): ' . env('APP_URL', 'http://example.com') . '/api/gamezone/callback'
                                ),

                            Select::make('gamezone.base_price')
                                ->label('Gunakan Harga Dasar (Base Price Tier)')
                                ->options([
                                    'harga'       => 'Harga Regular',
                                    'harga_silver' => 'Harga Silver',
                                    'harga_gold'   => 'Harga Gold',
                                    'harga_pro'    => 'Harga Pro (Paling Murah)',
                                ])
                                ->default('harga')
                                ->required()
                                ->helperText('Pilih tier harga yang akan dijadikan HPP/modal dari Gamezone. Lebih murah = margin lebih fleksibel.'),

                            TextInput::make('gamezone.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk pengunjung belum login'),

                            TextInput::make('gamezone.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk member biasa'),

                            TextInput::make('gamezone.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk member Gold'),

                            TextInput::make('gamezone.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk member Platinum'),

                            TextInput::make('gamezone.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk Reseller'),
                        ]),

                    // ===================== BUTTERFLYSHOP =====================
                    Tabs\Tab::make('Butterflyshop')
                        ->visible(config('services.providers.butterflyshop'))
                        ->schema([
                            TextInput::make('butterflyshop.api_key')
                                ->label('API Key (Query/Body)')
                                ->password()
                                ->revealable()
                                ->required(),
                                
                            TextInput::make('butterflyshop.secret_token')
                                ->label('Secret Token (Header X-API-KEY)')
                                ->password()
                                ->revealable()
                                ->required()
                                ->helperText(
                                    'Callback URL (opsional): ' . env('APP_URL', 'http://example.com') . '/api/butterflyshop/callback'
                                ),

                            TextInput::make('butterflyshop.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk pengunjung belum login'),

                            TextInput::make('butterflyshop.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk member biasa'),

                            TextInput::make('butterflyshop.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk member Gold'),

                            TextInput::make('butterflyshop.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk member Platinum'),

                            TextInput::make('butterflyshop.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk Reseller'),
                        ]),

                    Tabs\Tab::make('RezzxTools')
                        ->visible(config('services.providers.rezzxtools'))
                        ->schema([
                            TextInput::make('rezzxtools.api_key')
                                ->label('API Key RezzxTools')
                                ->password()
                                ->revealable()
                                ->helperText('Bearer token (rzx_live_...) dari dashboard seller RezzxTools. Dipakai untuk beli key & reset device.')
                                ->columnSpanFull(),

                            TextInput::make('rezzxtools.base_url')
                                ->label('Base URL API')
                                ->default('https://api.rezzxtools.com/api/x')
                                ->helperText('Default: https://api.rezzxtools.com/api/x (jangan diubah kecuali dokumentasi berubah).')
                                ->columnSpanFull(),

                            TextInput::make('rezzxtools.exchange_rate')
                                ->label('Kurs USD → IDR (Modal)')
                                ->numeric()
                                ->default(16200)
                                ->helperText('Harga modal IDR = (unit_cents / 100) × kurs ini.'),

                            TextInput::make('rezzxtools.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('rezzxtools.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Biasa'),

                            TextInput::make('rezzxtools.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Gold'),

                            TextInput::make('rezzxtools.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Platinum'),

                            TextInput::make('rezzxtools.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Reseller'),
                        ]),

                    Tabs\Tab::make('VipBestMods')
                        ->visible(config('services.providers.vipbestmods'))
                        ->schema([
                            TextInput::make('vipbestmods.api_key')
                                ->label('API Key (rpk_live_...)')
                                ->password()
                                ->revealable()
                                ->helperText('x-api-key dari dashboard reseller VipBestMods.')
                                ->columnSpanFull(),

                            TextInput::make('vipbestmods.secret_key')
                                ->label('API Secret (rsk_live_...)')
                                ->password()
                                ->revealable()
                                ->helperText('Secret untuk HMAC signature. JANGAN pernah ditaruh di sisi client.')
                                ->columnSpanFull(),

                            TextInput::make('vipbestmods.base_url')
                                ->label('Base URL API')
                                ->default('https://portalbm.my.id/api/reseller/v2')
                                ->helperText('Default: https://portalbm.my.id/api/reseller/v2 (domain baru VipBestMods)')
                                ->columnSpanFull(),

                            TextInput::make('vipbestmods.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user belum login'),

                            TextInput::make('vipbestmods.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Biasa'),

                            TextInput::make('vipbestmods.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Gold'),

                            TextInput::make('vipbestmods.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Platinum'),

                            TextInput::make('vipbestmods.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Persentase keuntungan untuk user Reseller'),
                        ]),

                    Tabs\Tab::make('Fluorite')
                        ->visible(config('services.providers.fluorite'))
                        ->schema([
                            TextInput::make('fluorite.api_key')
                                ->label('API Key Fluorite (flt_...)')
                                ->password()
                                ->revealable()
                                ->helperText('API key dari Reseller Workspace Fluorite (header X-API-Key).')
                                ->columnSpanFull(),

                            TextInput::make('fluorite.base_url')
                                ->label('Base URL API')
                                ->default('https://api.fluorite.info/api/v1')
                                ->helperText('Default: https://api.fluorite.info/api/v1')
                                ->columnSpanFull(),

                            TextInput::make('fluorite.durations')
                                ->label('Durasi Produk (hari)')
                                ->default('1,7,31')
                                ->helperText('Daftar durasi dipisah koma. Dipakai saat sync produk. Maks 31 hari per key.')
                                ->columnSpanFull(),

                            TextInput::make('fluorite.credit_price')
                                ->label('Harga 1 Kredit (Rp)')
                                ->numeric()
                                ->default(100)
                                ->helperText('Konversi kredit Fluorite ke IDR. Contoh: 1 credit = 100p → isi 100.'),

                            TextInput::make('fluorite.duration_costs')
                                ->label('Biaya Kredit per Durasi')
                                ->default('1:1,7:3,31:10')
                                ->helperText('Format: durasi_hari:jumlah_kredit, dipisah koma. Contoh: 1:1,7:3,31:10.')
                                ->columnSpanFull(),

                            TextInput::make('fluorite.profit_guest')
                                ->label('Profit Guest (%)')
                                ->numeric()
                                ->default(0),

                            TextInput::make('fluorite.profit')
                                ->label('Profit Basic (%)')
                                ->numeric()
                                ->default(0),

                            TextInput::make('fluorite.profit_gold')
                                ->label('Profit Gold (%)')
                                ->numeric()
                                ->default(0),

                            TextInput::make('fluorite.profit_platinum')
                                ->label('Profit Platinum (%)')
                                ->numeric()
                                ->default(0),

                            TextInput::make('fluorite.profit_reseller')
                                ->label('Profit Reseller (%)')
                                ->numeric()
                                ->default(0),

                            TextInput::make('fluorite.profit_seller')
                                ->label('Profit Seller (%)')
                                ->numeric()
                                ->default(0)
                                ->helperText('Kosongkan/0 = ikut profit Reseller.'),
                        ]),


                    Tabs\Tab::make('PAYIN')
                        ->schema([
                            TextInput::make('payin.api_key')
                                ->label('API Key')
                                ->password()
                                ->revealable()
                                ->helperText('API Key dari dashboard PAYIN (Pengaturan → API Key)'),

                            TextInput::make('payin.webhook_secret')
                                ->label('Webhook Secret')
                                ->password()
                                ->revealable()
                                ->helperText('Webhook Secret untuk verifikasi callback. Callback URL : ' . env('APP_URL', 'http://example.com') . '/api/payin/callback'),

                            TextInput::make('payin.expired_minutes')
                                ->label('Expired Minutes')
                                ->numeric()
                                ->default(30)
                                ->helperText('Masa berlaku QR dalam menit (1-1440). Default: 30 menit.'),
                        ]),

                    Tabs\Tab::make('GENSPAY')
                        ->schema([
                            TextInput::make('genspay.api_key')
                                ->label('API Key')
                                ->password()
                                ->revealable()
                                ->helperText('API Key project dari dashboard GensPay (menu Project). Callback URL : ' . env('APP_URL', 'http://example.com') . '/api/genspay/callback'),
                        ]),


                    Tabs\Tab::make('Tripay')
                        ->schema([
                            TextInput::make('tripay.merchant')
                                ->password()
                                ->revealable(),
                            TextInput::make('tripay.apikey')
                                ->password()
                                ->revealable(),
                            TextInput::make('tripay.privatekey')
                                ->password()
                                ->revealable()
                                ->helperText('Callback URL : ' . env('APP_URL', 'http://example.com') . '/api/tripay/callback'),
                        ]),
                    Tabs\Tab::make('Duitku')
                        ->schema([
                            TextInput::make('duitku.merchant')
                                ->password()
                                ->revealable(),

                            TextInput::make('duitku.apikey')
                                ->password()
                                ->revealable()
                                ->helperText('Callback URL : ' . env('APP_URL', 'http://example.com') . '/api/duitku/callback'),

                            Radio::make('duitku.environment')
                                ->label('Mode Transaksi')
                                ->options([
                                    'sandbox'    => 'Sandbox (Testing)',
                                    'production' => 'Production (Live)',
                                ])
                                ->default('sandbox')
                                ->inline()
                                ->helperText('Pilih mode transaksi Duitku: Sandbox untuk uji coba, Production untuk transaksi nyata.'),
                        ]),
                    Tabs\Tab::make('Tokopay')
                        ->schema([
                            TextInput::make('tokopay.merchant_id')
                                ->label('Merchant ID')
                                ->password()
                                ->revealable(),

                            TextInput::make('tokopay.secret_key')
                                ->label('Secret Key')
                                ->password()
                                ->revealable()
                                ->helperText('URL Webhook : ' . env('APP_URL', 'http://example.com') . '/api/tokopay/callback'),

                        ]),

                    Tabs\Tab::make('iPaymu')
                        ->schema([
                            TextInput::make('ipaymu.va')
                                ->label('Virtual Account')
                                ->password()
                                ->revealable()

                                ->helperText('VA kamu di iPaymu, contoh: 1179000899'),

                            TextInput::make('ipaymu.api_key')
                                ->label('API Key')
                                ->password()
                                ->revealable()

                                ->helperText('API Key dari dashboard iPaymu'),

                            Radio::make('ipaymu.environment')
                                ->label('Mode Transaksi')
                                ->options([
                                    'sandbox'    => 'Sandbox',
                                    'production' => 'Production',
                                ])
                                ->default('sandbox')
                                ->inline()
                                ->helperText('Pilih mode transaksi iPaymu: Sandbox untuk testing, Production untuk real.'),
                        ]),


                    Tabs\Tab::make('Notifikasi')
                        ->schema([

                            Section::make('Kontrol Notifikasi')
                                ->description('Atur notifikasi untuk Admin dan Pembeli.')
                                ->schema([

                                    // =====================
                                    // ADMIN
                                    // =====================
                                    Toggle::make('notifikasi.admin_wa_active')
                                        ->label('Notif Admin: WhatsApp')
                                        ->default(true),

                                    Toggle::make('notifikasi.admin_telegram_active')
                                        ->label('Notif Admin: Telegram')
                                        ->default(true),



                                    // =====================
                                    // BUYER
                                    // =====================
                                    Toggle::make('notifikasi.buyer_wa_active')
                                        ->label('NotifPembeli: WhatsApp')
                                        ->default(true),

                                    Toggle::make('notifikasi.buyer_email_active')
                                        ->label('Notif Pembeli: Email')
                                        ->default(true),

                                ])
                                ->columns(3)
                                ->collapsible(),
                            Section::make('Fonnte & Telegram (Notifikasi)')
                                ->description('Opsional — masukkan token API Fonnte dan Telegram jika ingin mengirim notifikasi otomatis ke WhatsApp & Telegram Admin.')
                                ->schema([
                                    TextInput::make('fonnte.token')
                                        ->label('Fonnte Token')
                                        ->password()
                                        ->revealable()
                                        ->helperText('Token API dari fonnte.com'),

                                    TextInput::make('telegram.token')
                                        ->label('Telegram Bot Token')
                                        ->password()
                                        ->revealable()
                                        ->helperText('Token bot Telegram, contoh: 123456789:ABCxxxx'),

                                    TextInput::make('telegram.chat_id')
                                        ->label('Telegram Admin Chat ID')
                                        ->helperText('Gunakan chat ID admin Telegram (bisa didapat dengan BotFather atau bot get_id).'),
                                ])
                                ->collapsible(),


                            Section::make('SMTP (Notifikasi Email)')
                                ->description('Opsional — atur koneksi SMTP untuk pengiriman email notifikasi.')
                                ->schema([
                                    TextInput::make('smtp.mailer')
                                        ->label('Mailer')
                                        ->default('smtp')
                                        ->helperText('Biasanya: smtp.'),

                                    TextInput::make('smtp.host')
                                        ->label('Host SMTP')
                                        ->placeholder('mail.nvdstore.com')
                                        ->helperText('Isi jika ingin mengaktifkan pengiriman email.'),

                                    TextInput::make('smtp.port')
                                        ->label('Port SMTP')
                                        ->numeric()
                                        ->default(587)
                                        ->helperText('Biasanya: 587 (TLS) atau 465 (SSL).'),

                                    TextInput::make('smtp.username')
                                        ->label('Username SMTP')
                                        ->placeholder('partner@nvdstore.com'),

                                    TextInput::make('smtp.password')
                                        ->label('Password SMTP')
                                        ->password()
                                        ->revealable(),

                                    Select::make('smtp.encryption')
                                        ->label('Tipe Enkripsi')
                                        ->options([
                                            'tls' => 'TLS',
                                            'ssl' => 'SSL',
                                            null => 'Tidak ada',
                                        ])
                                        ->default('tls'),

                                    TextInput::make('smtp.from_address')
                                        ->label('Alamat Pengirim (From Address)')
                                        ->email()
                                        ->placeholder('partner@nvdstore.com'),

                                    TextInput::make('smtp.from_name')
                                        ->label('Nama Pengirim (From Name)')
                                        ->default('NVD STORE INDONESIA'),
                                ])
                                ->collapsible(),

                            Section::make('Notifikasi Admin (WA)')
                                ->description('Kirim pesan otomatis ke admin saat pembayaran sukses atau order gagal.')
                                ->schema([

                                    TextInput::make('notifikasi.admin_number')
                                        ->label('Nomor WhatsApp Admin')
                                        ->placeholder('6281234567890')
                                        ->helperText('Gunakan format internasional tanpa +. Contoh: 6281234567890'),

                                    // =========================
                                    // TOGGLE ADMIN - SUKSES
                                    // =========================
                                    Toggle::make('notifikasi.admin_order_success_active')
                                        ->label('Aktifkan Notifikasi Order Sukses')
                                        ->default(true),

                                    Textarea::make('notifikasi.pesan_admin_order')
                                        ->label('Pesan Notifikasi Order Sukses ke Admin')
                                        ->rows(10)
                                        ->default(
                                            "*Orderan Baru / Pembayaran Sukses!*\n\n" .
                                                "Invoice: *{{order_id}}*\n" .
                                                "Produk: {{games}} - {{product}}\n" .
                                                "Pembeli: {{user_name}} ({{user_email}})\n" .
                                                "Metode: {{payment_method}}\n" .
                                                "Total: Rp {{total_price}}\n\n" .
                                                "📄 Cek invoice: {{invoice_url}}\n\n" .
                                                "_Dikirim otomatis dari {{app_name}}_"
                                        )
                                        ->helperText(
                                            'Tag: {{order_id}}, {{games}}, {{product}}, {{user_name}}, {{user_email}}, {{payment_method}}, {{total_price}}, {{invoice_url}}, {{app_name}}'
                                        ),

                                    // =========================
                                    // TOGGLE ADMIN - GAGAL
                                    // =========================
                                    Toggle::make('notifikasi.admin_order_failed_active')
                                        ->label('Aktifkan Notifikasi Order Gagal')
                                        ->default(true),

                                    Textarea::make('notifikasi.pesan_admin_order_gagal')
                                        ->label('Pesan Notifikasi Order Gagal ke Admin')
                                        ->rows(10)
                                        ->default(
                                            "❌ *ORDER GAGAL (PROVIDER)*\n\n" .
                                                "Invoice : *{{order_id}}*\n" .
                                                "Produk  : {{games}} - {{product}}\n" .
                                                "Pembeli : {{user_name}} ({{user_email}})\n" .
                                                "Metode  : {{payment_method}}\n" .
                                                "Total   : Rp {{total_price}}\n\n" .
                                                "*Detail Provider:*\n" .
                                                "{{provider_info}}\n\n" .
                                                "📄 Invoice: {{invoice_url}}\n\n" .
                                                "_{{app_name}}_"
                                        )
                                        ->helperText(
                                            'Tag: {{order_id}}, {{games}}, {{product}}, {{user_name}}, {{user_email}}, {{payment_method}}, {{total_price}}, {{provider_info}}, {{invoice_url}}, {{app_name}}'
                                        ),


                                ])

                                ->collapsible(),

                            Section::make('Pesan Otomatis untuk Pembeli (WA)')
                                ->schema([
                                    Toggle::make('notifikasi.pesan_menunggu_pembayaran_active')
                                        ->label('Aktifkan Pesan Menunggu Pembayaran')
                                        ->default(true),

                                    Textarea::make('notifikasi.pesan_menunggu_pembayaran')
                                        ->label('Pesan Menunggu Pembayaran (WA)')
                                        ->rows(15)
                                        ->default(
                                            "Hii..\n" .
                                                "Orderan kamu dengan Invoice *{{order_id}}* menunggu pembayaran.\n\n" .
                                                "Berikut adalah rincian pembelian:\n\n" .
                                                "- Produk: {{games}}\n" .
                                                "- Item: {{product}}\n" .
                                                "- Tujuan: {{destination}}\n" .
                                                "- Nickname: {{nickname}}\n" .
                                                "- Harga: Rp.{{total_price}},-\n" .
                                                "- Metode Pembayaran: {{payment_method}}\n\n" .
                                                "Cek Invoice : {{invoice_url}}\n" .
                                                "Silakan lakukan pembayaran sebelum waktu habis.\n\n" .
                                                "Terima Kasih ^^"
                                        )
                                        ->helperText(
                                            'Gunakan tag: {{order_id}}, {{games}}, {{product}}, {{final_price}}, {{fee}}, {{total_price}}, {{invoice_url}}, {{app_name}}'
                                        ),
                                    Toggle::make('notifikasi.pesan_pembayaran_berhasil_active')
                                        ->label('Aktifkan Pesan Pembayaran Berhasil')
                                        ->default(true),

                                    Textarea::make('notifikasi.pesan_pembayaran_berhasil')
                                        ->label('Pesan Pembayaran Berhasil (WA)')
                                        ->rows(15)
                                        ->default(
                                            "Hii..\n" .
                                                "Orderan kamu dengan Invoice *{{order_id}}* sudah berhasil dibayar dan sedang kami proses!\n\n" .
                                                "Berikut adalah rincian pembelian:\n\n" .
                                                "- Produk: {{games}}\n" .
                                                "- Item: {{product}}\n" .
                                                "- Tujuan: {{destination}}\n" .
                                                "- Nickname: {{nickname}}\n" .
                                                "- Harga: Rp. {{total_price}},-\n" .
                                                "- Metode Pembayaran: {{payment_method}}\n\n" .
                                                "Mohon ditunggu ya kak, kami proses orderanmu secepatnya :)\n" .
                                                "Jika belum diterima dalam beberapa menit, silakan hubungi admin dengan menyertakan No Invoice agar kami bantu cek.\n\n" .
                                                "_Terima Kasih ^^_"
                                        )
                                        ->helperText(
                                            'Gunakan tag: {{order_id}}, {{games}}, {{product}}, {{destination}}, {{nickname}}, {{payment_method}}, {{total_price}}, {{invoice_url}}, {{app_name}}'
                                        ),

                                    Toggle::make('notifikasi.pesan_pesanan_sukses_active')
                                        ->label('Aktifkan Pesan Pesanan Sukses')
                                        ->default(true),

                                    Textarea::make('notifikasi.pesan_pesanan_sukses')
                                        ->label('Pesan Pesanan Sukses / Done (WA)')
                                        ->rows(15)
                                        ->default(
                                            "Done !!\n" .
                                                "Orderan kamu dengan Invoice *{{order_id}}* sudah Sukses Terkirim!\n\n" .
                                                "Berikut adalah rincian pembelian:\n\n" .
                                                "- Produk: {{games}}\n" .
                                                "- Item: {{product}}\n" .
                                                "- Tujuan: {{destination}}\n" .
                                                "- Nickname: {{nickname}}\n" .
                                                "- Harga: Rp. {{total_price}},-\n" .
                                                "- Metode Pembayaran: {{payment_method}}\n" .
                                                "- Keterangan/SN: {{sn_or_note}}\n\n" .
                                                "Jika masih belum diterima silahkan kontak kami dengan mengirimkan No Invoice biar kami bantu cek ^^.\n" .
                                                "Mohon berikan ulasan ya kak 🙏\n" .
                                                "Cek Invoice : {{invoice_url}}\n\n" .
                                                "_Terima Kasih ^^_"
                                        )
                                        ->helperText(
                                            'Gunakan tag: {{order_id}}, {{games}}, {{product}}, {{destination}}, {{sn_or_note}}, {{payment_method}}, {{total_price}}, {{invoice_url}}, {{app_name}}'
                                        ),


                                    Toggle::make('notifikasi.pesan_pembayaran_gagal_active')
                                        ->label('Aktifkan Pesan Orderan Gagal')
                                        ->default(true),

                                    Textarea::make('notifikasi.pesan_pembayaran_gagal')
                                        ->label('Pesan Orderan Gagal (WA)')
                                        ->rows(15)
                                        ->default(
                                            "Halo kak,\n\n" .
                                                "Mohon maaf, pembayaran untuk Invoice *{{order_id}}* *GAGAL diproses*.\n\n" .
                                                "- Produk: {{games}}\n" .
                                                "- Item: {{product}}\n" .
                                                "- Tujuan: {{destination}}\n" .
                                                "- Metode Pembayaran: {{payment_method}}\n" .
                                                "- Total: Rp {{total_price}}\n\n" .
                                                "Silakan coba ulangi pembayaran atau gunakan metode lain.\n" .
                                                "Jika saldo terpotong namun status gagal, segera hubungi admin.\n\n" .
                                                "_{{app_name}}_"
                                        )
                                        ->helperText(
                                            'Gunakan tag: {{order_id}}, {{games}}, {{product}}, {{destination}}, {{sn_or_note}}, {{payment_method}}, {{total_price}}, {{invoice_url}}, {{app_name}}'
                                        ),

                                    Toggle::make('notifikasi.pesan_pembayaran_expired_active')
                                        ->label('Aktifkan Pesan Pembayaran Expired')
                                        ->default(true),

                                    Textarea::make('notifikasi.pesan_pembayaran_expired')
                                        ->label('Pesan Pembayaran Expired (WA)')
                                        ->rows(15)
                                        ->default(
                                            "Halo kak,\n\n" .
                                                "Order dengan Invoice *{{order_id}}* telah *EXPIRED* karena belum dilakukan pembayaran hingga batas waktu.\n\n" .
                                                "- Produk: {{games}}\n" .
                                                "- Item: {{product}}\n" .
                                                "- Tujuan: {{destination}}\n" .
                                                "- Total: Rp {{total_price}}\n\n" .
                                                "Silakan lakukan pemesanan ulang melalui website kami.\n" .
                                                "Jika ada kendala, hubungi admin ya kak.\n\n" .
                                                "_{{app_name}}_"
                                        )
                                        ->helperText(
                                            'Gunakan tag: {{order_id}}, {{games}}, {{product}}, {{destination}}, {{sn_or_note}}, {{payment_method}}, {{total_price}}, {{invoice_url}}, {{app_name}}'
                                        ),




                                ])
                                ->collapsible(),

                            Section::make('Pesan Otomatis untuk Deposit (WA)')
                                ->description('Notifikasi khusus untuk transaksi deposit.')
                                ->schema([

                                    // =====================
                                    // MENUNGGU PEMBAYARAN
                                    // =====================
                                    Toggle::make('notifikasi.deposit_pending_active')
                                        ->label('Aktifkan Notifikasi Deposit Menunggu')
                                        ->default(true),

                                    Textarea::make('notifikasi.deposit_pending')
                                        ->label('Template Deposit Menunggu Pembayaran')
                                        ->rows(10)
                                        ->default(
                                            "Halo kak 👋\n\n" .
                                                "Deposit dengan Invoice *{{deposit_id}}* sedang menunggu pembayaran.\n\n" .
                                                "- Nominal: Rp {{amount}}\n" .
                                                "- Metode: {{payment_method}}\n" .
                                                "- Expired: {{expired_at}}\n\n" .
                                                "Segera lakukan pembayaran ya 🙏\n\n" .
                                                "Cek: {{invoice_url}}\n\n" .
                                                "_{{app_name}}_"
                                        )
                                        ->helperText('Tag: {{deposit_id}}, {{amount}}, {{payment_method}}, {{expired_at}}, {{invoice_url}}, {{app_name}}'),

                                    // =====================
                                    // BERHASIL
                                    // =====================
                                    Toggle::make('notifikasi.deposit_success_active')
                                        ->label('Aktifkan Notifikasi Deposit Berhasil')
                                        ->default(true),

                                    Textarea::make('notifikasi.deposit_success')
                                        ->label('Template Deposit Berhasil')
                                        ->rows(10)
                                        ->default(
                                            "✅ *Deposit Berhasil!*\n\n" .
                                                "Invoice: *{{deposit_id}}*\n" .
                                                "Nominal: Rp {{amount}}\n" .
                                                "Metode: {{payment_method}}\n" .
                                                "Saldo: Rp {{balance}}\n\n" .
                                                "Saldo sudah masuk dan siap digunakan 🚀\n\n" .
                                                "_{{app_name}}_"
                                        )
                                        ->helperText('Tag: {{deposit_id}}, {{amount}}, {{payment_method}}, {{balance}}, {{app_name}}'),

                                    // =====================
                                    // EXPIRED
                                    // =====================
                                    Toggle::make('notifikasi.deposit_expired_active')
                                        ->label('Aktifkan Notifikasi Deposit Expired')
                                        ->default(true),

                                    Textarea::make('notifikasi.deposit_expired')
                                        ->label('Template Deposit Expired')
                                        ->rows(10)
                                        ->default(
                                            "⏰ *Deposit Expired*\n\n" .
                                                "Invoice: *{{deposit_id}}*\n" .
                                                "Nominal: Rp {{amount}}\n\n" .
                                                "Deposit dibatalkan karena melewati batas waktu.\n\n" .
                                                "Silakan buat deposit baru ya 🙏\n\n" .
                                                "_{{app_name}}_"
                                        )
                                        ->helperText('Tag: {{deposit_id}}, {{amount}}, {{app_name}}'),

                                ])
                                ->columns(1)
                                ->collapsible()
                                ->extraAttributes(['class' => 'border rounded-lg p-4']),

                            Section::make('Test Kirim WhatsApp')
                                ->description('Kirim test WhatsApp menggunakan template yang aktif')
                                ->schema([

                                    Select::make('test.template')
                                        ->label('Template key')
                                        ->required()
                                        ->options([
                                            'menunggu' => 'Menunggu Pembayaran',
                                            'berhasil' => 'Pembayaran Berhasil',
                                            'expired'  => 'Pembayaran Kadaluarsa',
                                            'gagal'    => 'Pesan Orderan Gagal',
                                            'sukses'   => 'Pesanan Sukses',
                                            'deposit_pending' => 'Deposit Menunggu',
                                            'deposit_success' => 'Deposit Berhasil',
                                            'deposit_expired' => 'Deposit Expired',
                                            'admin_success' => 'ADMIN - Order Sukses',
                                            'admin_failed'  => 'ADMIN - Order Gagal',
                                        ]),

                                    TextInput::make('test.phone')
                                        ->label('Nomor Tujuan (opsional)')
                                        ->placeholder('628xxxxxxxxxx')
                                        ->helperText('Kosongkan untuk pakai nomor dummy'),

                                    Actions::make([
                                        Action::make('Preview')
                                            ->action(function (Get $get) {

                                                $service = app(\App\Services\NotificationService::class);
                                                $order   = $service->makeDummyOrder(
                                                    $get('test.phone') ?: '628111111111'
                                                );

                                                $key = $get('test.template');
                                                $msg = '';

                                                match ($key) {

                                                    // =====================
                                                    // BUYER
                                                    // =====================
                                                    'menunggu', 'berhasil', 'expired', 'gagal', 'sukses' => (
                                                        function () use ($service, $order, $key, &$msg) {
                                                            $map = $service->getTemplateMap();
                                                            $msg = $service->buildMessage($map[$key] ?? '', $order);
                                                        }
                                                    )(),

                                                    'deposit_pending', 'deposit_success', 'deposit_expired' => (
                                                        function () use ($service, &$msg, $key) {

                                                            $dummy = new \App\Models\Deposit([
                                                                'invoice_number' => 'DEP123456',
                                                                'amount' => 100000,
                                                                'payment_name' => 'QRIS',
                                                                'expired_at' => now()->addMinutes(30),
                                                            ]);

                                                            $dummy->setRelation('user', (object)[
                                                                'saldo' => 250000
                                                            ]);

                                                            $map = [
                                                                'deposit_pending' => 'notifikasi.deposit_pending',
                                                                'deposit_success' => 'notifikasi.deposit_success',
                                                                'deposit_expired' => 'notifikasi.deposit_expired',
                                                            ];

                                                            $msg = $service->buildDepositMessage($map[$key], $dummy);
                                                        }
                                                    )(),

                                                    // =====================
                                                    // ADMIN
                                                    // =====================
                                                    'admin_success' => (
                                                        function () use ($service, $order, &$msg) {
                                                            $msg = $service->buildAdminPreview(
                                                                'notifikasi.pesan_admin_order',
                                                                $order
                                                            );
                                                        }
                                                    )(),

                                                    'admin_failed' => (
                                                        function () use ($service, $order, &$msg) {
                                                            $msg = $service->buildAdminPreview(
                                                                'notifikasi.pesan_admin_order_gagal',
                                                                $order
                                                            );
                                                        }
                                                    )(),
                                                };

                                                Notification::make()
                                                    ->title('Preview Pesan')
                                                    ->body($msg ?: 'Template kosong / tidak aktif')
                                                    ->info()
                                                    ->send();
                                            }),


                                        Action::make('Kirim')
                                            ->requiresConfirmation()
                                            ->action(function (Get $get) {

                                                $service = app(\App\Services\NotificationService::class);
                                                $order   = $service->makeDummyOrder(
                                                    $get('test.phone') ?: '628111111111'
                                                );

                                                $key = $get('test.template');
                                                $result = 'Template tidak dikenali';

                                                match ($key) {

                                                    // =====================
                                                    // BUYER
                                                    // =====================
                                                    'menunggu', 'berhasil', 'expired', 'gagal', 'sukses' => (
                                                        function () use ($service, $key, $order, &$result) {
                                                            $result = $service->testSend($key, $order->whatsapp);
                                                        }
                                                    )(),
                                                    'deposit_pending', 'deposit_success', 'deposit_expired' => (
                                                        function () use ($service, &$result, $key) {

                                                            $dummy = new \App\Models\Deposit([
                                                                'invoice_number' => 'DEP123456',
                                                                'amount' => 100000,
                                                                'payment_name' => 'QRIS',
                                                                'expired_at' => now()->addMinutes(30),
                                                            ]);

                                                            $dummy->setRelation('user', (object)[
                                                                'whatsapp' => '628111111111',
                                                                'saldo' => 250000
                                                            ]);

                                                            match ($key) {
                                                                'deposit_pending' => $service->depositPending($dummy),
                                                                'deposit_success' => $service->depositSuccess($dummy),
                                                                'deposit_expired' => $service->depositExpired($dummy),
                                                            };

                                                            $result = 'Test deposit berhasil dikirim';
                                                        }
                                                    )(),


                                                    // =====================
                                                    // ADMIN
                                                    // =====================
                                                    'admin_success' => (
                                                        function () use ($service, $order, &$result) {
                                                            $service->notifyAdmin($order);
                                                            $result = 'Notif ADMIN Order Sukses dikirim';
                                                        }
                                                    )(),

                                                    'admin_failed' => (
                                                        function () use ($service, $order, &$result) {
                                                            $service->notifyAdminOrderFailed($order);
                                                            $result = 'Notif ADMIN Order Gagal dikirim';
                                                        }
                                                    )(),
                                                };

                                                Notification::make()
                                                    ->title($result)
                                                    ->success()
                                                    ->send();
                                            }),
                                    ])->columnSpanFull(),
                                ])
                                ->collapsible(),

                        ]),

                    // ===================== POINT REWARD =====================
                    Tabs\Tab::make('Point Reward')
                        ->schema([
                            Section::make('⭐ Sistem Point Reward')
                                ->description('Konfigurasi fitur point reward untuk user. User mendapat point setiap transaksi berhasil dan bisa menukar point menjadi saldo.')
                                ->schema([
                                    Toggle::make('point.enabled')
                                        ->label('Aktifkan Fitur Point')
                                        ->default(false)
                                        ->helperText('Jika aktif, user akan mendapat point setiap transaksi berhasil.'),

                                    TextInput::make('point.min_transaction')
                                        ->label('Minimal Transaksi per 1 Point (Rp)')
                                        ->numeric()
                                        ->default(1000)
                                        ->helperText('Contoh: isi 1000 artinya setiap Rp 1.000 transaksi = 1 point. Transaksi Rp 15.000 = 15 point.'),

                                    TextInput::make('point.value_per_point')
                                        ->label('Nilai 1 Point (Rp)')
                                        ->numeric()
                                        ->default(1)
                                        ->helperText('Contoh: isi 1 artinya 1 point = Rp 1 saldo saat ditukar.'),

                                    TextInput::make('point.min_redeem')
                                        ->label('Minimal Point untuk Penukaran')
                                        ->numeric()
                                        ->default(100)
                                        ->helperText('User harus mengumpulkan minimal sekian point sebelum bisa menukar ke saldo.'),
                                ])
                                ->columns(1),
                        ]),

                    Tabs\Tab::make('reCAPTCHA')
                        ->schema([
                            Section::make('Google reCAPTCHA v2')
                                ->description('Konfigurasi reCAPTCHA untuk form login dan registrasi.')
                                ->schema([
                                    Toggle::make('recaptcha.active')
                                        ->label('Aktifkan reCAPTCHA')
                                        ->default(false)
                                        ->helperText('Jika aktif, form login dan registrasi akan menampilkan reCAPTCHA.'),

                                    TextInput::make('recaptcha.site_key')
                                        ->label('Site Key')
                                        ->helperText('Site Key dari Google reCAPTCHA Admin Console.')
                                        ->placeholder('6Lc...'),

                                    TextInput::make('recaptcha.secret_key')
                                        ->label('Secret Key')
                                        ->password()
                                        ->helperText('Secret Key dari Google reCAPTCHA Admin Console.')
                                        ->placeholder('6Lc...'),
                                ])
                                ->columns(1),
                        ]),

                    // ============================================================
                    // 📱 GOPAY MERCHANT (via helper.odzre.my.id)
                    // ============================================================
                    Tabs\Tab::make('GoPay Merchant')
                        ->schema([
                            Section::make('🟢 GoPay Merchant (Odzre Tools)')
                                ->description('Konfigurasi pembayaran QRIS dinamis menggunakan GoPay Merchant via helper.odzre.my.id')
                                ->schema([
                                    TextInput::make('gopay_merchant.apikey')
                                        ->label('API Key Odzre')
                                        ->password()
                                        ->placeholder('YOUR_SECRET_TOKEN')
                                        ->helperText('API Key dari dashboard helper.odzre.my.id')
                                        ->columnSpanFull(),

                                    Textarea::make('gopay_merchant.qris_string')
                                        ->label('Kode QRIS Statis GoPay Merchant')
                                        ->rows(4)
                                        ->placeholder('00020101021226610014COM.GO-JEK.WWW...')
                                        ->helperText('Salin kode QRIS statis dari akun GoPay Merchant kamu')
                                        ->columnSpanFull(),

                                    Select::make('gopay_merchant.digit_mode')
                                        ->label('Mode Digit Unik')
                                        ->options([
                                            'random' => 'Random (tambah 0-99)',
                                            '2'      => '2 Digit (tambah 0-99)',
                                            '3'      => '3 Digit (tambah 0-999)',
                                            '4'      => '4 Digit (tambah 0-9999)',
                                        ])
                                        ->default('random')
                                        ->helperText('Digit unik ditambahkan ke nominal agar setiap transaksi bisa dibedakan. Misal Rp 50.000 + 42 = Rp 50.042'),

                                    TextInput::make('gopay_merchant.expired_minutes')
                                        ->label('Expired (menit)')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(60)
                                        ->default(30)
                                        ->helperText('Masa berlaku QRIS (1-60 menit, default: 30)'),
                                ])
                                ->columns(2),
                        ]),

                    // ============================================================
                    // 📱 ORDERKOUTA (via helper.odzre.my.id)
                    // ============================================================
                    Tabs\Tab::make('OrderKuota')
                        ->icon('heroicon-o-qr-code')
                        ->schema([
                            Section::make('🔵 OrderKuota (Odzre Tools)')
                                ->description('Konfigurasi pembayaran QRIS dinamis menggunakan OrderKuota via helper.odzre.my.id')
                                ->schema([
                                    TextInput::make('orderkouta.apikey')
                                        ->label('API Key Odzre')
                                        ->password()
                                        ->placeholder('YOUR_SECRET_TOKEN')
                                        ->helperText('API Key dari dashboard helper.odzre.my.id (bisa sama dengan GoPay Merchant)')
                                        ->columnSpanFull(),

                                    Textarea::make('orderkouta.qris_string')
                                        ->label('Kode QRIS Statis OrderKuota')
                                        ->rows(4)
                                        ->placeholder('00020101021226610014COM.GO-JEK.WWW...')
                                        ->helperText('Salin kode QRIS statis dari akun OrderKuota kamu')
                                        ->columnSpanFull(),

                                    Select::make('orderkouta.digit_mode')
                                        ->label('Mode Digit Unik')
                                        ->options([
                                            'random' => 'Random (tambah 0-99)',
                                            '2'      => '2 Digit (tambah 0-99)',
                                            '3'      => '3 Digit (tambah 0-999)',
                                            '4'      => '4 Digit (tambah 0-9999)',
                                        ])
                                        ->default('random')
                                        ->helperText('Digit unik ditambahkan ke nominal agar setiap transaksi bisa dibedakan'),

                                    TextInput::make('orderkouta.expired_minutes')
                                        ->label('Expired (menit)')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(60)
                                        ->default(30)
                                        ->helperText('Masa berlaku QRIS (1-60 menit, default: 30)'),
                                ])
                                ->columns(2),
                        ]),

                    // ============================================================
                    // 📱 ODZREPAY (via pay.odzreshop.id)
                    // ============================================================
                    Tabs\Tab::make('OdzrePay')
                        ->icon('heroicon-o-qr-code')
                        ->schema([
                            Section::make('🟣 OdzrePay (pay.odzreshop.id)')
                                ->description('Pembayaran QRIS dinamis via Rest API v1 pay.odzreshop.id (berbeda dari GoPay Merchant / OrderKuota lama)')
                                ->schema([
                                    TextInput::make('odzre_pay.api_key')
                                        ->label('API Key OdzrePay')
                                        ->password()
                                        ->placeholder('odzre_live_xxxxxxxxxxxxxxxxxxxx')
                                        ->helperText('API Key dari dashboard pay.odzreshop.id (Proyek → API key). Hanya tampil sekali saat dibuat.')
                                        ->columnSpanFull(),

                                    TextInput::make('odzre_pay.base_url')
                                        ->label('Base URL')
                                        ->placeholder('https://pay.odzreshop.id/api/v1')
                                        ->helperText('Default: https://pay.odzreshop.id/api/v1 (jangan diubah kecuali dokumentasi berubah)'),

                                    TextInput::make('odzre_pay.expiry_minutes')
                                        ->label('Expired (menit)')
                                        ->numeric()
                                        ->minValue(5)
                                        ->maxValue(1440)
                                        ->default(60)
                                        ->helperText('Masa berlaku QRIS (5-1440 menit, default: 60)'),

                                    Placeholder::make('odzre_pay_callback_url')
                                        ->label('URL Callback (Webhook)')
                                        ->content(fn () => new HtmlString(
                                            '<code style="background:#f1f5f9;color:#0f172a;padding:6px 10px;border-radius:8px;font-size:12px;word-break:break-all">'
                                            . rtrim(env('APP_URL', 'http://example.com'), '/') . '/api/odzrepay/callback'
                                            . '</code>'
                                        ))
                                        ->helperText('Atur URL ini di dashboard pay.odzreshop.id (Webhook URL proyek). Sistem juga mengirim URL ini otomatis pada setiap transaksi.'),
                                ])
                                ->columns(2),
                        ]),

                    // ============================================================
                    // 🔑 RESET KEY (HG Cheats + Drip)
                    // ============================================================
                    Tabs\Tab::make('Reset Key')
                        ->icon('heroicon-o-key')
                        ->schema([
                            Section::make('🎮 HG Cheats — Reset HWID')
                                ->description('Konfigurasi API untuk fitur Reset HWID Key di panel Reseller.')
                                ->schema([
                                    TextInput::make('hgcheats.apikey')
                                        ->label('API Key HG Cheats')
                                        ->password()
                                        ->placeholder('Masukkan API Key dari HGCheats')
                                        ->helperText('API Key ini digunakan untuk mengakses endpoint reset HWID di hgcheats.online')
                                        ->columnSpanFull(),
                                ])
                                ->columns(2),

                            Section::make('💧 Drip — Reset License Key')
                                ->description('Konfigurasi API untuk fitur Reset License Key Drip di panel Reseller.')
                                ->schema([
                                    TextInput::make('drip.api_key')
                                        ->label('API Key Drip')
                                        ->password()
                                        ->placeholder('Masukkan API Key Drip Reseller')
                                        ->helperText('API Key dari dripclientstore.shop untuk mengakses endpoint reset license key.')
                                        ->columnSpanFull(),
                                ])
                                ->columns(2),

                            Section::make('👻 Phantom — Reset Device')
                                ->description('Konfigurasi API untuk fitur Reset Device Key Phantom di panel Reseller.')
                                ->schema([
                                    TextInput::make('phantom.api_key')
                                        ->label('API Key Phantom')
                                        ->password()
                                        ->placeholder('phk_xxxxxxxxxxxxxxxxxxxx')
                                        ->helperText('API Key (Bearer Token) dari seller.ph4nt0m.lol untuk mengakses endpoint reset device key.')
                                        ->columnSpanFull(),
                                ])
                                ->columns(2),
                        ]),

                ])
        ];
    }
}

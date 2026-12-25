<?php

namespace App\Filament\Reseller\Pages;

use App\Models\Setting;
use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ResetKeyHG extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-key';
    protected static ?string $navigationLabel = 'Reset Key';
    protected static ?string $title = 'RESET KEY';
    protected static ?string $slug = 'reset-device';
    protected static string $view = 'filament.reseller.pages.reset-key-hg';
    protected static ?int $navigationSort = 5;

    public ?string $provider = 'hg';
    public ?string $username = null;
    public ?string $license_key = null;
    public ?string $phantom_key = null;
    public ?string $rezzx_key = null;
    public ?string $fluorite_key = null;

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Reset Key')
                ->icon('heroicon-o-key')
                ->description('Pilih provider dan masukkan data untuk mereset key.')
                ->schema([
                    Forms\Components\Select::make('provider')
                        ->label('Provider')
                        ->options([
                            'hg'        => 'HG Cheats (Reset HWID)',
                            'drip'      => 'Drip (Reset License Key)',
                            'phantom'   => 'Phantom (Reset Device)',
                            'rezzxtools'=> 'RezzxTools (Reset Device)',
                            'fluorite'  => 'Fluorite (Reset HWID)',
                        ])
                        ->default('hg')
                        ->required()
                        ->reactive()
                        ->columnSpanFull(),

                    // HG field
                    Forms\Components\TextInput::make('username')
                        ->label('Username HG Cheats')
                        ->required()
                        ->placeholder('Masukkan username HG Cheats')
                        ->maxLength(100)
                        ->visible(fn ($get) => $get('provider') === 'hg'),

                    // Drip field
                    Forms\Components\TextInput::make('license_key')
                        ->label('License Key Drip')
                        ->required()
                        ->placeholder('Masukkan license key yang ingin direset')
                        ->maxLength(255)
                        ->visible(fn ($get) => $get('provider') === 'drip'),

                    // Phantom field
                    Forms\Components\TextInput::make('phantom_key')
                        ->label('Key Phantom')
                        ->required()
                        ->placeholder('Contoh: PHTM-XXX-XXXX-XXX')
                        ->maxLength(255)
                        ->visible(fn ($get) => $get('provider') === 'phantom'),

                    // RezzxTools field
                    Forms\Components\TextInput::make('rezzx_key')
                        ->label('Key RezzxTools')
                        ->required()
                        ->placeholder('Contoh: REZZX-XXXX-XXXX-XXXX-XXXX')
                        ->maxLength(255)
                        ->visible(fn ($get) => $get('provider') === 'rezzxtools'),

                    // Fluorite field
                    Forms\Components\TextInput::make('fluorite_key')
                        ->label('License Key Fluorite')
                        ->required()
                        ->placeholder('Masukkan license key Fluorite')
                        ->maxLength(255)
                        ->visible(fn ($get) => $get('provider') === 'fluorite'),
                ])->columns(1),
        ]);
    }

    public function submit(): void
    {
        if ($this->provider === 'drip') {
            $this->submitDrip();
        } elseif ($this->provider === 'phantom') {
            $this->submitPhantom();
        } elseif ($this->provider === 'rezzxtools') {
            $this->submitRezzxtools();
        } elseif ($this->provider === 'fluorite') {
            $this->submitFluorite();
        } else {
            $this->submitHG();
        }
    }

    /**
     * Reset HWID Key via HG Cheats API
     */
    protected function submitHG(): void
    {
        $this->validate([
            'username' => 'required|string|max:100',
        ]);

        $apiKey = Setting::where('key', 'hgcheats.apikey')->value('value');

        if (empty($apiKey)) {
            Log::warning('🔑 [HG RESET] API Key kosong!', [
                'user' => auth()->user()->name ?? auth()->id(),
            ]);

            Notification::make()
                ->title('Konfigurasi belum lengkap')
                ->body('API Key HG Cheats belum dikonfigurasi di Settings.')
                ->danger()
                ->send();
            return;
        }

        $maskedKey = substr($apiKey, 0, 6) . '***' . substr($apiKey, -4);
        $endpoint  = 'https://hgcheats.online/api/reset.php';

        Log::info('🔑 [HG RESET] Mengirim request...', [
            'endpoint'   => $endpoint,
            'username'   => $this->username,
            'api_key'    => $maskedKey,
            'user'       => auth()->user()->name ?? auth()->id(),
        ]);

        try {
            // Sesuai docs HG: Content-Type: application/json + X-API-Key header + body {"username":"..."}
            $response = Http::asJson()
                ->withHeaders([
                    'X-API-Key' => $apiKey,
                ])
                ->timeout(15)
                ->post($endpoint, [
                    'username' => $this->username,
                ]);

            $httpStatus = $response->status();
            $rawBody    = $response->body();
            $result     = $response->json();

            Log::info('🔑 [HG RESET] Response diterima', [
                'username'    => $this->username,
                'http_status' => $httpStatus,
                'raw_body'    => $rawBody,
                'parsed_json' => $result,
                'user'        => auth()->user()->name ?? auth()->id(),
            ]);

            // Cek HTTP error codes dulu
            if ($httpStatus === 403) {
                Log::error('🔑 [HG RESET] 403 Forbidden!', [
                    'username' => $this->username,
                    'raw_body' => $rawBody,
                    'headers'  => $response->headers(),
                ]);

                Notification::make()
                    ->title('403 Forbidden ⛔')
                    ->body(
                        'Server HG Cheats menolak request.' . "\n\n" .
                        'Kemungkinan penyebab:' . "\n" .
                        '• API Key salah atau expired' . "\n" .
                        '• IP server kamu diblokir oleh HG' . "\n" .
                        '• Firewall/Cloudflare memblokir' . "\n\n" .
                        '📋 Raw Response: ' . mb_substr($rawBody, 0, 300)
                    )
                    ->danger()
                    ->send();
                return;
            }

            if ($httpStatus === 401) {
                Notification::make()
                    ->title('401 Unauthorized ⛔')
                    ->body('API Key tidak valid. Periksa kembali di Settings → Reset Key.')
                    ->danger()
                    ->send();
                return;
            }

            if ($httpStatus >= 500) {
                Notification::make()
                    ->title('Server Error (' . $httpStatus . ')')
                    ->body('Server HG Cheats sedang error. Coba lagi nanti.' . "\n\n" . '📋 ' . mb_substr($rawBody, 0, 300))
                    ->danger()
                    ->send();
                return;
            }

            if ($result['success'] ?? false) {
                Notification::make()
                    ->title('Reset Berhasil! ✅')
                    ->body('HWID untuk username "' . $this->username . '" berhasil direset.')
                    ->success()
                    ->send();

                $this->reset('username');
            } else {
                $message = $result['message'] ?? $result['error'] ?? 'Tidak ada pesan error dari server.';

                Log::warning('🔑 [HG RESET] Reset gagal', [
                    'username'    => $this->username,
                    'http_status' => $httpStatus,
                    'message'     => $message,
                    'full_result' => $result,
                ]);

                Notification::make()
                    ->title('Reset Gagal')
                    ->body(
                        $message . "\n\n" .
                        '📋 HTTP Status: ' . $httpStatus . "\n" .
                        '📋 Raw Response: ' . mb_substr($rawBody, 0, 300)
                    )
                    ->danger()
                    ->send();
            }

        } catch (\Throwable $e) {
            Log::error('❌ [HG RESET] Exception!', [
                'username'  => $this->username,
                'error'     => $e->getMessage(),
                'file'      => $e->getFile() . ':' . $e->getLine(),
                'trace'     => mb_substr($e->getTraceAsString(), 0, 500),
                'user'      => auth()->user()->name ?? auth()->id(),
            ]);

            Notification::make()
                ->title('Terjadi kesalahan')
                ->body(
                    'Gagal menghubungi server HG Cheats.' . "\n\n" .
                    '❌ Error: ' . $e->getMessage()
                )
                ->danger()
                ->send();
        }
    }



    /**
     * Reset License Key via Drip API
     */
    protected function submitDrip(): void
    {
        $this->validate([
            'license_key' => 'required|string|max:255',
        ]);

        $apiKey = Setting::where('key', 'drip.api_key')->value('value');

        if (empty($apiKey)) {
            Notification::make()
                ->title('Konfigurasi belum lengkap')
                ->body('API Key Drip belum dikonfigurasi di Settings.')
                ->danger()
                ->send();
            return;
        }

        try {
            $response = Http::asForm()->post('https://dripclientstore.shop/reseller-api.php', [
                'api_key'     => $apiKey,
                'license_key' => $this->license_key,
            ]);

            $result = $response->json();

            Log::info('🔑 [DRIP RESET] Response', [
                'license_key' => $this->license_key,
                'result'      => $result,
                'user'        => auth()->user()->name ?? auth()->id(),
            ]);

            if ($result['success'] ?? false) {
                $resetCount = $result['reset_count_today'] ?? '?';
                $dailyLimit = $result['daily_limit'] ?? '?';

                Notification::make()
                    ->title('Reset Berhasil! ✅')
                    ->body(
                        'License key berhasil direset.' . "\n" .
                        'Reset hari ini: ' . $resetCount . '/' . $dailyLimit
                    )
                    ->success()
                    ->send();

                $this->reset('license_key');
            } else {
                $code    = $result['code'] ?? 'UNKNOWN';
                $message = $result['error'] ?? 'Reset gagal, silakan coba lagi.';

                // Pesan khusus berdasarkan error code
                $title = match ($code) {
                    'ALREADY_FREE' => 'Key Sudah Free',
                    'DRIP_FAILED'  => 'Drip Menolak',
                    'DAILY_LIMIT'  => 'Limit Harian Tercapai',
                    'RATE_LIMIT'   => 'Terlalu Cepat',
                    'AUTH_MISSING' => 'API Key Tidak Valid',
                    default        => 'Reset Gagal',
                };

                $color = $code === 'ALREADY_FREE' ? 'warning' : 'danger';

                $body = $message;
                if (isset($result['reset_count_today'], $result['daily_limit'])) {
                    $body .= "\nReset hari ini: " . $result['reset_count_today'] . '/' . $result['daily_limit'];
                }

                Notification::make()
                    ->title($title)
                    ->body($body)
                    ->color($color)
                    ->{$color === 'warning' ? 'warning' : 'danger'}()
                    ->send();
            }

        } catch (\Throwable $e) {
            Log::error('❌ [DRIP RESET] Error: ' . $e->getMessage());

            Notification::make()
                ->title('Terjadi kesalahan')
                ->body('Gagal menghubungi server Drip: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Reset Device Key via Phantom API
     *
     * POST https://seller.ph4nt0m.lol/api/v1/keys/{KEY}/reset-device
     * Header: Authorization: Bearer {api_key}
     */
    protected function submitPhantom(): void
    {
        $this->validate([
            'phantom_key' => 'required|string|max:255',
        ]);

        $apiKey = Setting::where('key', 'phantom.api_key')->value('value');

        if (empty($apiKey)) {
            Notification::make()
                ->title('Konfigurasi belum lengkap')
                ->body('API Key Phantom belum dikonfigurasi di Settings.')
                ->danger()
                ->send();
            return;
        }

        $endpoint = 'https://seller.ph4nt0m.lol/api/v1/keys/' . rawurlencode(trim($this->phantom_key)) . '/reset-device';

        $maskedKey = substr($apiKey, 0, 6) . '***' . substr($apiKey, -4);

        Log::info('🔑 [PHANTOM RESET] Mengirim request...', [
            'endpoint'    => $endpoint,
            'phantom_key' => $this->phantom_key,
            'api_key'     => $maskedKey,
            'user'        => auth()->user()->name ?? auth()->id(),
        ]);

        try {
            $response = Http::asJson()
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                ])
                ->timeout(15)
                ->post($endpoint);

            $httpStatus = $response->status();
            $rawBody    = $response->body();
            $result     = $response->json();

            Log::info('🔑 [PHANTOM RESET] Response diterima', [
                'phantom_key' => $this->phantom_key,
                'http_status' => $httpStatus,
                'raw_body'    => $rawBody,
                'parsed_json' => $result,
                'user'        => auth()->user()->name ?? auth()->id(),
            ]);

            if ($httpStatus === 401 || $httpStatus === 403) {
                Notification::make()
                    ->title($httpStatus . ' Unauthorized ⛔')
                    ->body('API Key Phantom tidak valid atau ditolak server. Periksa kembali di Settings → Reset Key.' . "\n\n" . '📋 ' . mb_substr($rawBody, 0, 300))
                    ->danger()
                    ->send();
                return;
            }

            if ($httpStatus >= 500) {
                Notification::make()
                    ->title('Server Error (' . $httpStatus . ')')
                    ->body('Server Phantom sedang error. Coba lagi nanti.' . "\n\n" . '📋 ' . mb_substr($rawBody, 0, 300))
                    ->danger()
                    ->send();
                return;
            }

            if ($result['ok'] ?? false) {
                $resetsUsed = $result['resets_used'] ?? '?';
                $resetsLeft = $result['resets_left'] ?? '?';

                Notification::make()
                    ->title('Reset Berhasil! ✅')
                    ->body(
                        'Device untuk key "' . $this->phantom_key . '" berhasil direset.' . "\n" .
                        'Reset digunakan: ' . $resetsUsed . "\n" .
                        'Reset tersisa: ' . $resetsLeft
                    )
                    ->success()
                    ->send();

                $this->reset('phantom_key');
            } else {
                $message = $result['error'] ?? $result['message'] ?? 'Tidak ada pesan error dari server.';

                Notification::make()
                    ->title('Reset Gagal')
                    ->body(
                        $message . "\n\n" .
                        '📋 HTTP Status: ' . $httpStatus . "\n" .
                        '📋 Raw Response: ' . mb_substr($rawBody, 0, 300)
                    )
                    ->danger()
                    ->send();
            }

        } catch (\Throwable $e) {
            Log::error('❌ [PHANTOM RESET] Exception!', [
                'phantom_key' => $this->phantom_key,
                'error'       => $e->getMessage(),
                'file'        => $e->getFile() . ':' . $e->getLine(),
                'user'        => auth()->user()->name ?? auth()->id(),
            ]);

            Notification::make()
                ->title('Terjadi kesalahan')
                ->body(
                    'Gagal menghubungi server Phantom.' . "\n\n" .
                    '❌ Error: ' . $e->getMessage()
                )
                ->danger()
                ->send();
        }
    }

    /**
     * Reset (unbind) device via RezzxTools API
     *
     * POST https://api.rezzxtools.com/api/x/keys/reset
     * Header: Authorization: Bearer {api_key}
     * Body: {"key": "REZZX-..."}
     */
    protected function submitRezzxtools(): void
    {
        $this->validate([
            'rezzx_key' => 'required|string|max:255',
        ]);

        $result = app(\App\Services\RezzxtoolsService::class)->resetDevice($this->rezzx_key);

        if ($result['ok'] ?? false) {
            $resets = $result['device_resets'] ?? [];
            $cleared = $result['cleared'] ?? '?';

            $body = 'Device untuk key "' . $this->rezzx_key . '" berhasil direset.' . "\n" .
                'Device dibersihkan: ' . $cleared;

            if (isset($resets['used'])) {
                $left = $resets['left'] ?? null;
                $body .= "\nReset digunakan: " . $resets['used']
                    . ' | Tersisa: ' . ($left === null ? '∞' : $left);
            }

            Notification::make()
                ->title('Reset Berhasil! ✅')
                ->body($body)
                ->success()
                ->send();

            $this->reset('rezzx_key');
            return;
        }

        $code = $result['error'] ?? 'UNKNOWN';
        $message = $result['message'] ?? 'Reset gagal.';

        $title = match ($code) {
            'NOTHING_TO_RESET' => 'Tidak Ada Device',
            'NOT_FOUND'        => 'Key Tidak Ditemukan',
            'HWID_LIMIT'       => 'Kuota Reset Habis',
            'NOT_ALLOWED'      => 'Fitur Tidak Aktif',
            'UNAUTHORIZED'     => 'API Key Tidak Valid',
            'IP_NOT_ALLOWED'   => 'IP Tidak Diizinkan',
            default            => 'Reset Gagal',
        };

        Notification::make()
            ->title($title)
            ->body('[' . $code . '] ' . $message)
            ->warning()
            ->send();
    }

    /**
     * Reset HWID via Fluorite API
     *
     * POST https://api.fluorite.info/api/v1/license/reset-hwid
     * Header: X-API-Key
     * Body: {"key": "..."}
     */
    protected function submitFluorite(): void
    {
        $this->validate([
            'fluorite_key' => 'required|string|max:255',
        ]);

        $result = app(\App\Services\FluoriteService::class)->resetDevice($this->fluorite_key);

        if ($result['ok'] ?? false) {
            Notification::make()
                ->title('Reset HWID Berhasil ✅')
                ->body($result['message'] ?? ('HWID untuk key "' . $this->fluorite_key . '" berhasil direset.'))
                ->success()
                ->send();

            $this->reset('fluorite_key');
            return;
        }

        Notification::make()
            ->title('Reset HWID Gagal')
            ->body($result['message'] ?? 'Gagal reset HWID.')
            ->danger()
            ->send();
    }
}

<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Log;

/**
 * Dispatcher terpusat untuk meneruskan order ke service provider yang sesuai.
 * Menggantikan blok switch/match yang sebelumnya terduplikasi di banyak controller.
 */
class OrderProviderDispatcher
{
    /**
     * Daftar provider → service class.
     * Urutan/nilai mengikuti perilaku lama di tiap controller.
     */
    protected function map(): array
    {
        return [
            'digiflazz'      => DigiflazzService::class,
            'vipreseller'    => VipResellerService::class,
            'moogold'        => MoogoldService::class,
            'yigames'        => YigamesService::class,
            'bostgame'       => BostGameService::class,
            'excellstore'    => ExcellStoreService::class,
            'tokofrans'      => TokofransService::class,
            'tokovoucher'    => TokovoucherService::class,
            'nvdstore'       => NvdStoreService::class,
            'uniplay'        => UniPlayService::class,
            'stock'          => StockService::class,
            'gamezone'       => GamezoneService::class,
            'butterflyshop'  => ButterflyshopService::class,
            'mytopupku'      => MytopupkuService::class,
            'rezzxtools'     => RezzxtoolsService::class,
            'vipbestmods'    => VipBestmodsService::class,
            'fluorite'       => FluoriteService::class,
            'manual'         => AccountService::class,
        ];
    }

    /**
     * Proses order ke provider. Default (provider tak dikenal) → AccountService (manual),
     * sama seperti perilaku sebelumnya.
     *
     * @return mixed Hasil pemanggilan service (sebagian service mengembalikan array/bool).
     */
    public function dispatch(Order $order): mixed
    {
        $provider = strtolower($order->provider ?? '');
        $map      = $this->map();

        $serviceClass = $map[$provider] ?? AccountService::class;

        return app($serviceClass)->process($order);
    }

    /**
     * Versi fire-and-log: menangani exception agar pemanggil tidak perlu try/catch.
     * Mengembalikan true jika sukses, false jika exception.
     */
    public function dispatchSafely(Order $order, string $tag = 'DISPATCH'): bool
    {
        try {
            $this->dispatch($order);
            return true;
        } catch (\Throwable $e) {
            Log::error("❌ [{$tag}] Gagal kirim order {$order->order_id} ke provider {$order->provider}: " . $e->getMessage());
            return false;
        }
    }
}

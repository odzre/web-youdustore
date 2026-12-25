<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductDigiflazzController;

class FetchProductDigiflazz extends Command
{
    protected $signature = 'product:fetch-digiflazz
                            {mode=update : Mode fetch (update/create), default update untuk cronjob}
                            {--brands= : Filter brand, pisahkan dengan koma (hanya untuk create manual)}';

    protected $description = 'Fetch product Digiflazz (update-only untuk cronjob, create manual kalau diperlukan)';

    public function handle()
    {
        $modeArg = $this->argument('mode');
        $brandsOption = $this->option('brands');

        if (app()->runningInConsole() && !$brandsOption && $modeArg !== 'create') {
            $mode = 'update';
        } else {
            $mode = $modeArg;
        }

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return;
        }

        $updateOnly = $mode === 'update';
        $brands = $brandsOption ? explode(',', $brandsOption) : [];

        $this->info(
            $updateOnly
                ? '🔄 Menjalankan UPDATE produk Digiflazz (cronjob safe)...'
                : '➕ Menjalankan CREATE produk Digiflazz (manual CLI)...'
        );

        /**
         * ======================================================
         *   CREATE REQUEST PALSU UNTUK CONTROLLER
         * ======================================================
         */
        $request = Request::create('/fetch-digiflazz', 'POST', [
            'update_only' => $updateOnly,
            'brands'      => $brands,
        ]);

        $controller = new ProductDigiflazzController();
        $response = $controller->fetchProduct($request);

        $data = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Sukses.'));
        } else {
            $this->error('❌ ' . ($data['message'] ?? 'Gagal.'));
            if (isset($data['error'])) {
                $this->error('Error: ' . $data['error']);
            }
        }
    }
}

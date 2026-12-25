<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductButterflyshopController;

class FetchProductButterflyshop extends Command
{
    protected $signature = 'product:fetch-butterflyshop
                            {mode=update : Mode fetch (update/create), default update untuk cronjob}
                            {--brands= : Filter brand, pisahkan dengan koma (hanya untuk create manual)}';

    protected $description = 'Fetch product Butterflyshop (update-only untuk cronjob, create manual kalau diperlukan)';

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
                ? '🔄 Menjalankan UPDATE produk Butterflyshop (cronjob safe)...'
                : '➕ Menjalankan CREATE produk Butterflyshop (manual CLI)...'
        );

        $request = Request::create('/fetch-butterflyshop', 'POST', [
            'update_only' => $updateOnly,
            'brands'      => $brands,
        ]);

        $controller = new ProductButterflyshopController();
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

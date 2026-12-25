<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductGamezoneController;

class FetchProductGamezone extends Command
{
    protected $signature = 'product:fetch-gamezone
                            {mode=update : Pilih mode: update atau create}
                            {--kategori= : Filter kategori/brand (pisahkan dengan koma, opsional)}';

    protected $description = 'Sinkronisasi produk dari GamezoneShop (update-only atau create+update, dengan filter kategori opsional)';

    public function handle()
    {
        $mode         = $this->argument('mode');
        $kategoriOpt  = $this->option('kategori');

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return;
        }

        $kategori   = $kategoriOpt ? explode(',', $kategoriOpt) : [];
        $updateOnly = $mode === 'update';

        $this->info(($updateOnly ? '🔄 Updating' : '➕ Creating') . ' GamezoneShop products...');

        if (!empty($kategori)) {
            $this->info('🔖 Filter kategori: ' . implode(', ', $kategori));
        }

        // Buat request tiruan ke controller
        $request = Request::create('/fetch-product/gamezone', 'POST', [
            'update_only' => $updateOnly,
            'kategori'    => $kategori,
        ]);

        $controller = new ProductGamezoneController();
        $response   = $controller->fetchProduct($request);
        $data       = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Berhasil.'));
        } else {
            $this->error('❌ ' . ($data['message'] ?? 'Gagal.'));
            if (isset($data['error'])) {
                $this->error('Detail: ' . $data['error']);
            }
        }
    }
}

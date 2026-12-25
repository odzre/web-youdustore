<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductExcellStoreController;

class FetchProductExcellStore extends Command
{
    protected $signature = 'product:fetch-excellstore
                            {mode=update : Pilih mode: update atau create}
                            {--brands= : Filter brand (pisahkan dengan koma)}';

    protected $description = 'Sinkronisasi produk dari ExcellStore (update-only atau create-only, dengan filter brand opsional)';

    public function handle()
    {
        $mode = $this->argument('mode');
        $brandsOption = $this->option('brands');

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return;
        }

        $brands = $brandsOption ? explode(',', $brandsOption) : [];
        $updateOnly = $mode === 'update';

        $this->info(($updateOnly ? '🔄 Updating' : '➕ Creating') . ' ExcellStore products...');

        $request = Request::create('/fetch-product/excellstore', 'POST', [
            'update_only' => $updateOnly,
            'brands' => $brands,
        ]);

        $controller = new ProductExcellStoreController();
        $response = $controller->fetchProduct($request);
        $data = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Berhasil.'));
        } else {
            $this->error('❌ ' . ($data['message'] ?? 'Gagal.'));
            if (isset($data['error'])) {
                $this->error('Detail error: ' . $data['error']);
            }
        }
    }
}

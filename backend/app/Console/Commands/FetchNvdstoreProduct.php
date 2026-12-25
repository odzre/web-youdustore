<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductNvdstoreController;

class FetchNvdstoreProduct extends Command
{
    protected $signature = 'product:fetch-nvdstore
                            {mode=update : Pilih mode: update atau create}
                            {--brands= : Filter brand, pisahkan dengan koma}
                            {--sandbox=false : Jalankan dalam mode sandbox (true/false)}';

    protected $description = 'Fetch produk dari NVDSTORE (update-only atau create-only, dengan filter brand opsional)';

    public function handle()
    {
        $mode = $this->argument('mode');
        $brandsOption = $this->option('brands');
        $sandbox = filter_var($this->option('sandbox'), FILTER_VALIDATE_BOOLEAN);

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return;
        }

        $brands = $brandsOption ? explode(',', $brandsOption) : [];
        $updateOnly = $mode === 'update';

        $this->info(($updateOnly ? '🔄 Updating' : '➕ Creating') . ' NVDSTORE products…');

        if ($sandbox) {
            $this->info('🧪 Mode Sandbox aktif — transaksi hanya simulasi.');
        }

        // Buat fake request ke controller
        $request = Request::create('/fetch-product/nvdstore', 'POST', [
            'update_only' => $updateOnly,
            'brands'      => $brands,
            'sandbox'     => $sandbox,
        ]);

        $controller = new ProductNvdstoreController();
        $response   = $controller->fetchProduct($request);

        $data = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Sukses.'));
        } else {
            $this->error('❌ ' . ($data['message'] ?? 'Gagal.'));
            if (isset($data['error'])) {
                $this->error('Detail error: ' . $data['error']);
            }
        }
    }
}

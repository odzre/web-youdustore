<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductBostGameController;

class FetchProductBostGame extends Command
{
    protected $signature = 'product:fetch-bostgame
                            {mode=update : Pilih mode: update atau create}
                            {--brands= : Filter brand (pisahkan dengan koma)}
                            {--sandbox=false : Mode sandbox (true/false)}';

    protected $description = 'Sinkronisasi produk dari BostGame (update-only atau create-only, dengan filter brand opsional)';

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

        $this->info(($updateOnly ? '🔄 Updating' : '➕ Creating') . ' BostGame products...');
        if ($sandbox) $this->info('🧪 Mode Sandbox aktif — tidak akan mengubah data di server.');

        // ✅ buat request tiruan ke controller agar bisa gunakan logika sama
        $request = Request::create('/fetch-product/bostgame', 'POST', [
            'update_only' => $updateOnly,
            'brands' => $brands,
            'sandbox' => $sandbox,
        ]);

        // panggil controller-nya langsung
        $controller = new ProductBostGameController();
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

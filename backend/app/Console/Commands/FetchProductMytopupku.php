<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductMytopupkuController;

class FetchProductMytopupku extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'product:fetch-mytopupku 
                            {mode=update : Pilih mode: update atau create}
                            {--brands= : Brand yang dipilih, pisahkan dengan koma (opsional)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch product MYTOPUPKU (update-only atau create-only, dapat difilter berdasarkan brand)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $mode         = $this->argument('mode');
        $brandsOption = $this->option('brands');

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return;
        }

        $updateOnly = $mode === 'update';
        $brands     = $brandsOption ? explode(',', $brandsOption) : [];

        $this->info(($updateOnly ? '🔄 Updating' : '➕ Creating') . ' product data from MYTOPUPKU…');

        $request = Request::create('/fetch-mytopupku', 'POST', [
            'update_only' => $updateOnly,
            'brands'      => $brands,
        ]);

        $controller = new ProductMytopupkuController();
        $response   = $controller->fetchProduct($request);

        $data = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Operation sukses.'));
        } else {
            $this->error('❌ ' . ($data['message'] ?? 'Operation gagal.'));
            if (isset($data['error'])) {
                $this->error($data['error']);
            }
        }
    }
}

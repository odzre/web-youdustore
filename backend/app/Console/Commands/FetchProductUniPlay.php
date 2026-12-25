<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductUniPlayController;

class FetchProductUniPlay extends Command
{
    protected $signature = 'product:fetch-uniplay
                            {mode=update : Mode fetch (update/create), default update untuk cronjob}
                            {--type=all : Filter type: all|dtu|voucher}
                            {--entitas_ids=* : Filter entitas id UniPlay (boleh multiple)}';

    protected $description = 'Fetch product UniPlay (update-only untuk cronjob, create-only manual bisa per entitas/game)';

    public function handle()
    {
        $modeArg     = $this->argument('mode');
        $type        = $this->option('type') ?? 'all';
        $entitasIds  = $this->option('entitas_ids') ?? [];

        // default cronjob selalu update jika tidak create
        $mode = ($modeArg === 'create') ? 'create' : 'update';

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return Command::FAILURE;
        }

        if (!in_array($type, ['all', 'dtu', 'voucher'])) {
            $this->error('❌ Type tidak valid. Gunakan: all | dtu | voucher');
            return Command::FAILURE;
        }

        $updateOnly = $mode === 'update';

        $this->info(
            $updateOnly
                ? '🔄 Menjalankan UPDATE produk UniPlay (cronjob safe)...'
                : '➕ Menjalankan CREATE produk UniPlay (manual CLI)...'
        );

        $this->line("➡️ Type: {$type}");
        $this->line("➡️ Entitas IDs: " . (empty($entitasIds) ? '-' : implode(', ', $entitasIds)));

        /**
         * ======================================================
         *  REQUEST PALSU KE CONTROLLER (1 SUMBER LOGIC)
         * ======================================================
         */
        $request = Request::create('/uniplay/fetch', 'GET', [
            'type'        => $type,
            'update_only' => $updateOnly,
            'entitas_ids' => $entitasIds,
        ]);

        $controller = new ProductUniPlayController();
        $response   = $controller->fetchProduct($request);

        $data = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Sukses.'));
            $this->line("📦 Created: " . ($data['created'] ?? 0) . " | 🔁 Updated: " . ($data['updated'] ?? 0));
            return Command::SUCCESS;
        }

        $this->error('❌ ' . ($data['message'] ?? 'Gagal.'));
        if (isset($data['error'])) {
            $this->error('Error detail: ' . $data['error']);
        }

        return Command::FAILURE;
    }
}

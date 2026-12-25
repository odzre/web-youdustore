<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

class SyncProductJob implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  public string $provider;

  /**
   * @param string $provider -> Digiflazz, vipreseller, Moogold, dll
   */
  public function __construct(string $provider)
  {
    $this->provider = $provider;
  }

  public function handle(): void
  {
    $command = match ($this->provider) {
      'Digiflazz'   => 'product:fetch-digiflazz',
      'vipreseller' => 'product:fetch-vipreseller',
      'Moogold'     => 'product:fetch-moogold',
      'yigames'     => 'product:fetch-yigames',
      'bostgame'    => 'product:fetch-bostgame',
      'excellstore' => 'product:fetch-excellstore',
      'tokovoucher' => 'product:fetch-tokovoucher',
      'tokofrans'   => 'product:fetch-tokofrans',
      'uniplay'     => 'product:fetch-uniplay',
      'nvdstore'    => 'product:fetch-nvdstore',
      'gamezone'    => 'product:fetch-gamezone',
      'butterflyshop' => 'product:fetch-butterflyshop',
      default       => null
    };

    if (!$command) {
      return;
    }

    Artisan::call($command, ['mode' => 'update']);
  }
}

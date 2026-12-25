<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ApiAccessKeyGenerate extends Command
{
    // artisan command: php artisan key:generate-api
    protected $signature = 'key:generate-api {length=32}';
    protected $description = 'Generate a random numeric API_ACCESS_KEY and update .env';

    public function handle()
    {
        $length = (int) $this->argument('length');
        $key = '';

        for ($i = 0; $i < $length; $i++) {
            $key .= random_int(0, 9); // hanya angka
        }

        $this->info("Generated API_ACCESS_KEY: " . $key);

        $path = base_path('.env');

        //php artisan key:generate-api

        if (file_exists($path)) {
            file_put_contents(
                $path,
                preg_replace(
                    '/^API_ACCESS_KEY=.*$/m',
                    'API_ACCESS_KEY=' . $key,
                    file_get_contents($path)
                )
            );
            $this->info("API_ACCESS_KEY updated in .env file!");
        } else {
            $this->error(".env file not found!");
        }
    }
}


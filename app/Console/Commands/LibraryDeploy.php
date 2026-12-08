<?php

namespace App\Console\Commands;

use Database\Seeders\ProductionSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

#[Signature('library:deploy')]
#[Description('Run production migrations and the idempotent production seeder')]
class LibraryDeploy extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        try {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', [
                '--class' => ProductionSeeder::class,
                '--force' => true,
            ]);

            $this->output->write(Artisan::output());

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}

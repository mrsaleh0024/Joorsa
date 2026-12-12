<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

final class DemoCommand extends Command
{
    protected $signature = 'joorsa:demo';

    protected $description = 'Seed demo data for local development and testing';

    public function handle(): int
    {
        if (! in_array($this->laravel->environment(), ['local', 'testing'], true)) {
            $this->error('The demo seeder only runs in local and testing environments.');

            return self::FAILURE;
        }

        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }
}

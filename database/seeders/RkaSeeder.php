<?php

namespace Database\Seeders;

use App\Services\AbtRkaImportService;
use Illuminate\Database\Seeder;

class RkaSeeder extends Seeder
{
    public function run(): void
    {
        app(AbtRkaImportService::class)->import(database_path('data/ABT2024.xlsx'), 'Sheet1', 2027);
    }
}

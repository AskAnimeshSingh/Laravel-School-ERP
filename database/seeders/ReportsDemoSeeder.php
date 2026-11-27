<?php

namespace Database\Seeders;

use App\Services\Reports\ReportCatalogService;
use Illuminate\Database\Seeder;

class ReportsDemoSeeder extends Seeder
{
    public function run(): void
    {
        app(ReportCatalogService::class)->ensureDefaults();
    }
}

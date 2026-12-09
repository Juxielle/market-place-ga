<?php

use Database\Seeders\CatalogAttributeSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(CatalogAttributeSeeder::class)->run();
    }

    public function down(): void
    {
        // Definitions can hold seller data and staff edits after deployment.
    }
};

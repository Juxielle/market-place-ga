<?php

use Database\Seeders\OfferFieldsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(OfferFieldsSeeder::class)->run();
    }

    public function down(): void
    {
        // Keep categories and attributes that may now have listings.
    }
};

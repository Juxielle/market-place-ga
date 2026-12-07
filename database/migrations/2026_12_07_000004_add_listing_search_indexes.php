<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->fullText(['title', 'description'], 'listings_keyword_index');
            $table->index(['currency', 'status', 'price'], 'listings_price_index');
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropFullText('listings_keyword_index');
            $table->dropIndex('listings_price_index');
        });
    }
};

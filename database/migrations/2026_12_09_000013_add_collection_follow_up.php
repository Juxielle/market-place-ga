<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_records', function (Blueprint $table) {
            $table->timestamp('availability_reminded_at')->nullable();
            $table->index(['status', 'availability_reminded_at', 'id'], 'collection_availability_index');
        });

        Schema::create('collection_import_duplicates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('batch');
            $table->json('lines');
            $table->timestamp('created_at');
            $table->unique(['collector_id', 'batch']);
        });
    }

    public function down(): void
    {
        DB::table('collection_records')->whereIn('status', ['sold', 'rented'])->update(['status' => 'withdrawn']);
        Schema::dropIfExists('collection_import_duplicates');
        Schema::table('collection_records', function (Blueprint $table) {
            $table->dropIndex('collection_availability_index');
            $table->dropColumn('availability_reminded_at');
        });
    }
};

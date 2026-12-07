<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('claimant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('verification_reference')->nullable();
            $table->timestamps();
            $table->unique(['collection_record_id', 'claimant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_claims');
    }
};

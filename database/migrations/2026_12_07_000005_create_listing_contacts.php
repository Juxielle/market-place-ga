<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'listing_id']);
        });

        Schema::create('listing_contacts', function (Blueprint $table) {
            $table->foreignId('listing_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('authorized_by')->constrained('users')->restrictOnDelete();
            $table->text('whatsapp_number');
            $table->timestamp('consented_at');
        });

        Schema::create('contact_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['listing_id', 'channel', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_events');
        Schema::dropIfExists('listing_contacts');
        Schema::dropIfExists('favorites');
    }
};

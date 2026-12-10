<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_authorization_proofs', function (Blueprint $table) {
            $table->foreignId('owner_authorization_id')->primary()->constrained()->restrictOnDelete();
            $table->string('extension', 4);
            $table->longText('contents');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_authorization_proofs');
    }
};

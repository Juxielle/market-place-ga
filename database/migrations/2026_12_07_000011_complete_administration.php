<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('professional_profiles', fn (Blueprint $table) => $table->string('logo_path')->nullable());
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('suspended_at')->nullable());
        Schema::table('listings', fn (Blueprint $table) => $table->timestamp('moderated_at')->nullable());
        Schema::create('content_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('reported_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reason', 500);
            $table->string('status', 20)->default('pending')->index();
            $table->string('decision_reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['reporter_id', 'listing_id']);
            $table->unique(['reporter_id', 'reported_user_id']);
        });
        Schema::create('moderation_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_report_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('reason', 500);
            $table->string('status', 20)->default('pending');
            $table->string('decision_reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['content_report_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_appeals');
        Schema::dropIfExists('content_reports');
        Schema::table('listings', fn (Blueprint $table) => $table->dropColumn('moderated_at'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('suspended_at'));
        Schema::table('professional_profiles', fn (Blueprint $table) => $table->dropColumn('logo_path'));
    }
};

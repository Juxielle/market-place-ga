<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->timestamp('moderated_at')->nullable();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 60);
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->json('details');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });

        $permission = DB::table('permissions')->insertGetId(['code' => 'moderate-reports']);
        foreach (DB::table('roles')->whereIn('code', ['moderator', 'admin', 'super-admin'])->pluck('id') as $role) {
            DB::table('permission_role')->insert(['permission_id' => $permission, 'role_id' => $role]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->where('code', 'moderate-reports')->delete();
        Schema::dropIfExists('audit_logs');
        Schema::table('messages', fn (Blueprint $table) => $table->dropColumn('moderated_at'));
    }
};

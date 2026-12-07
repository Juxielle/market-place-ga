<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
        });

        foreach (['role_user' => 'user', 'permission_role' => 'permission'] as $pivot => $related) {
            Schema::create($pivot, function (Blueprint $table) use ($related) {
                $table->foreignId('role_id')->constrained()->cascadeOnDelete();
                $table->foreignId("{$related}_id")->constrained()->cascadeOnDelete();
                $table->primary(['role_id', "{$related}_id"]);
            });
        }

        $roles = ['member', 'seller', 'professional', 'collector', 'moderator', 'admin', 'super-admin'];
        DB::table('roles')->insert(array_map(fn ($code) => ['code' => $code], $roles));
        $permission = DB::table('permissions')->insertGetId(['code' => 'access-backoffice']);
        $staff = DB::table('roles')->whereIn('code', ['collector', 'moderator', 'admin', 'super-admin'])->pluck('id');
        DB::table('permission_role')->insert($staff->map(fn ($role) => ['role_id' => $role, 'permission_id' => $permission])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};

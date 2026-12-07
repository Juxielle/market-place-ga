<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('collector_id')->constrained('users')->restrictOnDelete();
            $table->string('source', 25);
            $table->char('import_fingerprint', 64)->nullable()->unique();
            $table->text('owner_name');
            $table->text('owner_contact');
            $table->string('status', 25)->default('pending');
            $table->timestamps();
        });

        Schema::create('owner_authorizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_record_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->text('proof_reference');
            $table->date('agreed_on');
            $table->string('channel', 25);
            $table->json('scope');
            $table->timestamps();
        });

        foreach ([
            'submit-collection' => ['collector'],
            'review-collection' => ['admin', 'super-admin'],
        ] as $code => $roles) {
            $permission = DB::table('permissions')->insertGetId(['code' => $code]);
            foreach (DB::table('roles')->whereIn('code', $roles)->pluck('id') as $role) {
                DB::table('permission_role')->insert(['permission_id' => $permission, 'role_id' => $role]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_authorizations');
        Schema::dropIfExists('collection_records');
        DB::table('permissions')->whereIn('code', ['submit-collection', 'review-collection'])->delete();
    }
};

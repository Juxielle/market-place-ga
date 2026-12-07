<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function () {
            foreach ([
                ['Client de démonstration', 'client@gmail.com', 'client', 'member'],
                ['Administrateur de démonstration', 'admin@gmail.com', 'admin', 'admin'],
            ] as [$name, $email, $password, $role]) {
                $user = User::firstOrCreate(['email' => $email], [
                    'name' => $name,
                    'password' => $password,
                    'email_verified_at' => now(),
                ]);

                if ($user->wasRecentlyCreated) {
                    $user->roles()->attach(Role::where('code', $role)->firstOrFail());
                }
            }
        });
    }
}

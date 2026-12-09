<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('marketplace:remind-availability')->hourly()->withoutOverlapping(10);
Schedule::command('marketplace:reconcile-payments')->everyFifteenMinutes()->withoutOverlapping(10);

foreach (['admin' => 'administrateur', 'collector' => 'collecteur', 'moderator' => 'modérateur'] as $code => $label) {
    Artisan::command("marketplace:grant-{$code} {email}", function (string $email) use ($code, $label): int {
        $user = User::where('email', $email)->first();

        if (! $user?->hasVerifiedEmail()) {
            $this->error('Indiquez un compte dont l’adresse e-mail est vérifiée.');

            return 1;
        }

        $role = Role::where('code', $code)->firstOrFail();
        $user->roles()->syncWithoutDetaching([$role->id]);
        $this->info("Rôle {$label} attribué.");

        return 0;
    })->purpose("Accorder le rôle {$label} à un compte vérifié depuis le terminal");
}

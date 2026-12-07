<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AccountSessions extends Component
{
    public string $password = '';

    public function revokeOtherSessions(): void
    {
        abort_unless(config('session.driver') === 'database', 404);
        $this->validate(['password' => ['required', 'current_password']]);

        Auth::logoutOtherDevices($this->password);
        DB::connection(config('session.connection'))->table(config('session.table'))
            ->where('user_id', Auth::id())
            ->where('id', '!=', session()->getId())
            ->delete();

        $this->reset('password');
        session()->flash('status', 'Les autres sessions ont été fermées.');
        $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return view('livewire.account-sessions');
    }
}

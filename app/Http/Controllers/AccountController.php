<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginAccountRequest;
use App\Http\Requests\RegisterAccountRequest;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function register(RegisterAccountRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create($request->validated());
            $user->roles()->attach(Role::where('code', 'member')->firstOrFail());

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        event(new Registered($user));

        return redirect()->route('verification.notice');
    }

    public function login(LoginAccountRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->validated())) {
            throw ValidationException::withMessages(['email' => 'Identifiants invalides.']);
        }

        $request->session()->regenerate();

        if ($request->user()->can('access-backoffice')) {
            return redirect()->route('backoffice');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function dashboard(Request $request)
    {
        $id = $request->user()->id;

        return response()->view('account.dashboard', [
            'listingCount' => Listing::where('owner_id', $id)->count(),
            'favoriteCount' => Listing::visible()->whereHas('favorites', fn ($query) => $query->where('favorites.user_id', $id))->count(),
            'conversationCount' => Conversation::whereHas('participants', fn ($query) => $query->whereKey($id))->count(),
        ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route('dashboard');
    }

    public function resend(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Demande de vérification traitée.');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        Password::sendResetLink($request->validate(['email' => ['required', 'email', 'max:254']]));

        return back()->with('status', 'Si un compte correspond, vous recevrez un lien de réinitialisation.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(12), 'max:72'],
        ]);
        $status = Password::reset($credentials, function (User $user, string $password) {
            DB::transaction(function () use ($user, $password) {
                $user->forceFill(['password' => $password])->setRememberToken(Str::random(60));
                $user->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            });
            event(new PasswordReset($user));
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => 'Le lien de réinitialisation est invalide ou expiré.']);
        }

        return redirect()->route('login')->with('status', 'Mot de passe mis à jour.');
    }
}

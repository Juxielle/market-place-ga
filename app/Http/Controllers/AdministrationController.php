<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLog;
use App\Services\ListingPhotoStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdministrationController extends Controller
{
    private const ASSIGNABLE = ['seller', 'professional', 'collector', 'moderator'];

    public function index(Request $request)
    {
        $data = $request->validate([
            'section' => ['sometimes', 'in:overview,users,listings,audit'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $section = $data['section'] ?? 'overview';
        $term = $data['q'] ?? '';
        $match = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $records = match ($section) {
            'users' => User::with('roles')->when($term !== '', fn ($query) => $query
                ->where(fn ($fields) => $fields->whereRaw("name LIKE ? ESCAPE '!'", [$match])->orWhereRaw("email LIKE ? ESCAPE '!'", [$match])))
                ->latest('id')->paginate(25)->withQueryString(),
            'listings' => Listing::with(['category', 'location'])->when($term !== '', fn ($query) => $query
                ->where(fn ($fields) => $fields->whereRaw("title LIKE ? ESCAPE '!'", [$match])->orWhere('reference', $term)))
                ->latest('id')->paginate(25)->withQueryString(),
            'audit' => DB::table('audit_logs')->join('users', 'users.id', '=', 'audit_logs.actor_id')
                ->select('audit_logs.*', 'users.name as actor')->latest('audit_logs.id')->paginate(25)->withQueryString(),
            default => null,
        };
        $counts = $section === 'overview' ? [
            'Comptes' => User::count(), 'Comptes suspendus' => User::whereNotNull('suspended_at')->count(),
            'Annonces visibles' => Listing::visible()->count(),
            'Signalements ouverts' => DB::table('content_reports')->where('status', 'pending')->count() + DB::table('reports')->where('status', 'pending')->count(),
            'Paiements à rapprocher' => DB::table('payment_transactions')->where('status', 'review')->count(),
        ] : [];

        return response()->view('administration.overview', [
            'section' => $section, 'records' => $records, 'term' => $term, 'counts' => $counts,
            'assignable' => self::ASSIGNABLE,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function roles(Request $request, User $user, AuditLog $audit)
    {
        $data = $request->validate(['role' => ['required', 'in:'.implode(',', self::ASSIGNABLE)], 'operation' => ['required', 'in:grant,revoke']]);
        abort_if($user->id === $request->user()->id, 403);
        DB::transaction(function () use ($request, $user, $data, $audit) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            abort_if($user->roles()->whereIn('code', ['admin', 'super-admin'])->exists(), 403);
            abort_if($data['operation'] === 'grant' && (! $user->hasVerifiedEmail() || $user->suspended_at), 422);
            $role = Role::where('code', $data['role'])->firstOrFail();
            $changed = $data['operation'] === 'grant'
                ? $user->roles()->syncWithoutDetaching([$role->id])['attached'] !== []
                : $user->roles()->detach($role->id) > 0;
            if ($changed) {
                $audit->record($request->user()->id, 'user.role_changed', 'user', $user->id, $data);
            }
        }, 3);

        return back()->with('status', 'Rôles enregistrés.');
    }

    public function listing(Listing $listing)
    {
        return response()->view('administration.listing', [
            'listing' => $listing->load(['images', 'category', 'location', 'values.definition']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function image(Listing $listing, string $image, ListingPhotoStore $photos)
    {
        $path = $photos->thumbnail($listing->images()->where('reference', $image)->firstOrFail()->path);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Content-Type' => 'image/webp', 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

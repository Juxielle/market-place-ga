<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContentModerationController extends Controller
{
    public function report(Request $request, Listing $listing)
    {
        $listing = Listing::visible()->findOrFail($listing->id);
        $data = $request->validate(['target' => ['required', 'in:listing,user'], 'reason' => ['required', 'string', 'min:5', 'max:500']]);
        $actor = $request->user()->id;
        abort_if(($listing->owner_id ?? $listing->creator_id) === $actor || ($data['target'] === 'user' && ! $listing->owner_id), 403);
        $target = $data['target'] === 'listing' ? ['listing_id' => $listing->id] : ['reported_user_id' => $listing->owner_id];
        DB::table('content_reports')->insertOrIgnore($target + [
            'reporter_id' => $actor, 'reason' => $data['reason'], 'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('status', 'Signalement transmis à la modération.');
    }

    public function index()
    {
        $reports = DB::table('content_reports as reports')->leftJoin('listings', 'listings.id', '=', 'reports.listing_id')
            ->leftJoin('users', 'users.id', '=', 'reports.reported_user_id')
            ->select('reports.*', 'listings.title', 'listings.reference as listing_reference', 'users.name')->orderByRaw("reports.status = 'pending' DESC")
            ->orderByDesc('reports.id')->paginate(20);
        $appeals = DB::table('moderation_appeals')->where('status', 'pending')->latest('id')->paginate(20, pageName: 'appeals');

        return response()->view('moderation.content', compact('reports', 'appeals'))->header('Cache-Control', 'private, no-store');
    }

    public function decide(Request $request, int $report, AuditLog $audit)
    {
        $data = $this->decision($request);
        DB::transaction(function () use ($request, $report, $data, $audit) {
            $row = DB::table('content_reports')->lockForUpdate()->find($report);
            abort_unless($row, 404);
            abort_unless($row->status === 'pending', 409);
            $target = $this->target($row);
            abort_if($target === $request->user()->id, 403);
            if ($data['decision'] === 'upheld') {
                if ($row->listing_id) {
                    DB::table('listings')->where('id', $row->listing_id)->update(['moderated_at' => now()]);
                } else {
                    $user = User::lockForUpdate()->findOrFail($row->reported_user_id);
                    abort_if($user->can('access-backoffice'), 403);
                    $user->forceFill(['suspended_at' => now()])->save();
                }
            }
            DB::table('content_reports')->where('id', $report)->update([
                'status' => $data['decision'], 'decision_reason' => $data['reason'], 'updated_at' => now(),
            ]);
            $audit->record($request->user()->id, 'content-report.decided', 'content_report', $report, $data);
        }, 3);

        return back()->with('status', 'Décision enregistrée.');
    }

    public function appeals(Request $request)
    {
        $user = $request->user()->id;
        $reports = $this->affected($user)->whereIn('status', ['upheld', 'overturned'])->latest('id')->get();
        $appeals = DB::table('moderation_appeals')->where('user_id', $user)->get()->keyBy('content_report_id');

        return response()->view('moderation.appeals', compact('reports', 'appeals'))->header('Cache-Control', 'private, no-store');
    }

    public function appeal(Request $request, int $report)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $user = $request->user()->id;
        DB::transaction(function () use ($report, $user, $data) {
            abort_unless($this->affected($user)->where('status', 'upheld')->lockForUpdate()->find($report), 404);
            DB::table('moderation_appeals')->insertOrIgnore([
                'content_report_id' => $report, 'user_id' => $user, 'reason' => $data['reason'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);

        return redirect()->route('appeals.index')->with('status', 'Recours enregistré.');
    }

    public function decideAppeal(Request $request, int $appeal, AuditLog $audit)
    {
        $data = $this->decision($request);
        DB::transaction(function () use ($request, $appeal, $data, $audit) {
            $entry = DB::table('moderation_appeals')->lockForUpdate()->find($appeal);
            abort_unless($entry, 404);
            abort_unless($entry->status === 'pending', 409);
            $report = DB::table('content_reports')->lockForUpdate()->find($entry->content_report_id);
            abort_unless($report->status === 'upheld', 409);
            abort_if($entry->user_id === $request->user()->id || DB::table('audit_logs')
                ->where('subject_type', 'content_report')->where('subject_id', $report->id)
                ->where('actor_id', $request->user()->id)->exists(), 403);
            if ($data['decision'] === 'upheld') {
                $field = $report->listing_id ? 'listing_id' : 'reported_user_id';
                $id = $report->{$field};
                $table = $field === 'listing_id' ? 'listings' : 'users';
                DB::table($table)->lockForUpdate()->find($id);
                DB::table('content_reports')->where('id', $report->id)->update(['status' => 'overturned', 'updated_at' => now()]);
                if (! DB::table('content_reports')->where($field, $id)->where('status', 'upheld')->exists()) {
                    DB::table($table)->where('id', $id)->update([$field === 'listing_id' ? 'moderated_at' : 'suspended_at' => null]);
                }
            }
            DB::table('moderation_appeals')->where('id', $appeal)->update([
                'status' => $data['decision'], 'decision_reason' => $data['reason'], 'updated_at' => now(),
            ]);
            $audit->record($request->user()->id, 'appeal.decided', 'moderation_appeal', $appeal, $data);
        }, 3);

        return back()->with('status', 'Recours traité.');
    }

    private function affected(int $user): Builder
    {
        return DB::table('content_reports')->where(fn ($query) => $query->where('reported_user_id', $user)
            ->orWhereIn('listing_id', Listing::where('owner_id', $user)->orWhere(fn ($listing) => $listing->whereNull('owner_id')->where('creator_id', $user))->select('id')));
    }

    private function target(object $report): ?int
    {
        if ($report->reported_user_id) {
            return $report->reported_user_id;
        }

        $listing = Listing::findOrFail($report->listing_id);

        return $listing->owner_id ?? $listing->creator_id;
    }

    private function decision(Request $request): array
    {
        return $request->validate(['decision' => ['required', 'in:upheld,dismissed'], 'reason' => ['required', 'string', 'min:5', 'max:500']]);
    }
}

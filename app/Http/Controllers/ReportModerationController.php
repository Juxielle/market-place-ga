<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportModerationController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->validate(['status' => ['sometimes', 'in:pending,upheld,dismissed']])['status'] ?? 'pending';
        $reports = DB::table('reports')->join('messages', 'messages.id', '=', 'reports.message_id')
            ->join('users as senders', 'senders.id', '=', 'messages.sender_id')
            ->join('users as reporters', 'reporters.id', '=', 'reports.reporter_id')
            ->where('reports.status', $status)
            ->select('reports.*', 'messages.body', 'senders.name as sender', 'reporters.name as reporter')
            ->orderByDesc('reports.id')->paginate(20)->withQueryString();

        return response()->view('moderation.reports', compact('status', 'reports'))->header('Cache-Control', 'private, no-store');
    }

    public function decide(Request $request, int $report)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:upheld,dismissed'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $report, $data) {
            $current = DB::table('reports')->where('id', $report)->lockForUpdate()->first();
            abort_unless($current, 404);
            abort_unless($current->status === 'pending', 409);
            DB::table('reports')->where('id', $report)->update([
                'status' => $data['decision'],
                'updated_at' => now(),
            ]);
            if ($data['decision'] === 'upheld') {
                DB::table('messages')->where('id', $current->message_id)->whereNull('moderated_at')
                    ->update(['moderated_at' => now()]);
            }

            DB::table('audit_logs')->insert([
                'actor_id' => $request->user()->id,
                'action' => 'report.reviewed',
                'subject_type' => 'message_report',
                'subject_id' => $report,
                'details' => json_encode($data, JSON_THROW_ON_ERROR),
            ]);
        });

        return redirect()->route('moderation.reports')->with('status', 'Décision de modération enregistrée.');
    }
}

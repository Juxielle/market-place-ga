<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportMessageRequest;
use App\Http\Requests\SendMessageRequest;
use App\Models\Conversation;
use App\Models\Listing;
use App\Services\ConversationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        return view('messages.index', [
            'conversations' => Conversation::whereHas('participants', fn ($members) => $members->whereKey($request->user()->id))
                ->with(['listing', 'participants'])->latest('updated_at')->orderByDesc('id')->paginate(20),
            'unread' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function start(Request $request, Listing $listing, ConversationService $service)
    {
        $conversation = $service->start($request->user(), $listing);

        return redirect()->route('messages.show', $conversation->reference);
    }

    public function show(Conversation $conversation)
    {
        Gate::authorize('view', $conversation);

        return response()->view('messages.show', [
            'conversation' => $conversation->load('listing'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function send(SendMessageRequest $request, Conversation $conversation, ConversationService $service)
    {
        $service->send($request->user(), $conversation, $request->validated('body'));

        return redirect()->route('messages.show', $conversation->reference);
    }

    public function block(Request $request, Conversation $conversation, ConversationService $service)
    {
        $service->setBlock($request->user(), $conversation, true);

        return back()->with('status', 'Contact bloqué.');
    }

    public function unblock(Request $request, Conversation $conversation, ConversationService $service)
    {
        $service->setBlock($request->user(), $conversation, false);

        return back()->with('status', 'Contact débloqué.');
    }

    public function report(ReportMessageRequest $request, Conversation $conversation, string $message)
    {
        $reported = $conversation->messages()->where('reference', $message)
            ->where('sender_id', '!=', $request->user()->id)->firstOrFail();

        DB::table('reports')->insertOrIgnore([
            'reporter_id' => $request->user()->id,
            'message_id' => $reported->id,
            'reason' => $request->validated('reason'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Signalement enregistré.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\PaymentTransaction;
use App\Models\ProfessionalProfile;
use App\Models\PromotionPlan;
use App\Services\Payments\SandboxPaymentProvider;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index(Request $request, SandboxPaymentProvider $provider)
    {
        $user = $request->user();
        $listings = Listing::visible()->where('owner_id', $user->id)->orderBy('title')->get(['id', 'reference', 'title']);
        $selected = $listings->firstWhere('reference', '===', $request->query('listing'));
        if ($request->has('listing') && ! $selected) {
            return redirect()->route('owner.listings.index')->withErrors(['listing' => 'Cette annonce ne peut plus être boostée.']);
        }

        return view('payments.index', [
            'available' => $provider->available(),
            'listings' => $listings,
            'selected' => $selected,
            'professional' => ProfessionalProfile::where('user_id', $user->id)->exists(),
            'plans' => PromotionPlan::where('active', true)->orderBy('price')->get()->groupBy('kind'),
            'history' => PaymentTransaction::where('user_id', $user->id)->latest('id')->paginate(15),
            'subscriptions' => DB::table('subscriptions')->join('payment_transactions', 'payment_transactions.id', '=', 'subscriptions.payment_transaction_id')
                ->where('subscriptions.user_id', $user->id)->whereNull('revoked_at')->where('ends_at', '>', now())
                ->get(['ends_at', 'offer']),
        ]);
    }

    public function checkout(Request $request, PaymentService $payments, SandboxPaymentProvider $provider)
    {
        $data = $request->validate(['plan' => ['required', 'integer'], 'listing' => ['nullable', 'integer'], 'request_key' => ['required', 'uuid']]);
        $payment = $payments->checkout($provider, $request->user(), (int) $data['plan'], isset($data['listing']) ? (int) $data['listing'] : null, $data['request_key']);

        return redirect()->route('payments.show', $payment->reference);
    }

    public function show(Request $request, PaymentTransaction $payment, SandboxPaymentProvider $provider)
    {
        abort_unless($payment->user_id === $request->user()->id, 404);

        return response()->view('payments.show', [
            'payment' => $payment, 'available' => $provider->available(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function simulate(Request $request, PaymentTransaction $payment, PaymentService $payments, SandboxPaymentProvider $provider)
    {
        abort_unless($payment->user_id === $request->user()->id && $payment->provider === $provider->code(), 404);
        $data = $request->validate(['result' => ['required', 'in:paid,failed']]);
        if ($payment->status === 'pending' && $payment->expires_at->isFuture()) {
            [$body, $signature] = $provider->event($payment, $data['result']);
            $payments->confirm($provider, $body, $signature);
        }

        return redirect()->route('payments.show', $payment->reference);
    }

    public function webhook(Request $request, PaymentService $payments, SandboxPaymentProvider $provider)
    {
        abort_unless($provider->available(), 404);
        abort_if(strlen($request->getContent()) > 8192, 413);
        $payments->confirm($provider, $request->getContent(), (string) $request->header('X-Payment-Signature'));

        return response()->noContent();
    }
}

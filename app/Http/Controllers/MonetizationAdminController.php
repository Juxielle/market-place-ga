<?php

namespace App\Http\Controllers;

use App\Models\AdvertisingCampaign;
use App\Models\PaymentTransaction;
use App\Models\PromotionPlan;
use App\Services\Advertising;
use App\Services\AuditLog;
use App\Services\Payments\SandboxPaymentProvider;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MonetizationAdminController extends Controller
{
    public function index(Request $request)
    {
        $section = $request->validate(['section' => ['sometimes', 'in:plans,campaigns,payments']])['section'] ?? 'plans';
        $id = $request->validate(['edit' => ['sometimes', 'integer', 'min:1']])['edit'] ?? null;
        $data = match ($section) {
            'campaigns' => [
                'records' => AdvertisingCampaign::addSelect([
                    'impressions' => DB::table('advertising_impressions')->selectRaw('COALESCE(SUM(total), 0)')->whereColumn('advertising_campaign_id', 'advertising_campaigns.id'),
                    'clicks' => DB::table('advertising_clicks')->selectRaw('COALESCE(SUM(total), 0)')->whereColumn('advertising_campaign_id', 'advertising_campaigns.id'),
                ])->latest('id')->paginate(20)->withQueryString(),
                'entry' => $id ? AdvertisingCampaign::findOrFail($id) : new AdvertisingCampaign,
            ],
            'payments' => [
                'records' => PaymentTransaction::addSelect([
                    'event_count' => DB::table('payment_events')->selectRaw('COUNT(*)')->whereColumn('payment_transaction_id', 'payment_transactions.id'),
                ])->latest('id')->paginate(20)->withQueryString(),
                'sandbox' => app(SandboxPaymentProvider::class)->available(),
            ],
            default => [
                'records' => PromotionPlan::orderBy('kind')->orderBy('price')->paginate(20),
                'entry' => $id ? PromotionPlan::findOrFail($id) : new PromotionPlan,
            ],
        };

        return response()->view('payments.admin', $data + ['section' => $section])->header('Cache-Control', 'private, no-store');
    }

    public function plan(Request $request, AuditLog $audit, ?PromotionPlan $plan = null)
    {
        $plan ??= new PromotionPlan;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'alpha_dash:ascii', 'max:60', Rule::unique('promotion_plans')->ignore($plan->id)],
            'kind' => ['required', 'in:promotion,subscription'],
            'price' => ['required', 'integer', 'min:1', 'max:10000000'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:366'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'benefits' => ['nullable', 'string', 'max:3000'],
            'active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($data, $plan, $request, $audit) {
            $plan->fill($data + ['quota' => null, 'benefits' => null, 'currency' => config('marketplace.currency')])->save();
            $audit->record($request->user()->id, 'offer.saved', 'promotion_plan', $plan->id, []);
        });

        return redirect()->route('monetization.index')->with('status', 'Offre enregistrée.');
    }

    public function campaign(Request $request, AuditLog $audit, ?AdvertisingCampaign $campaign = null)
    {
        $campaign ??= new AdvertisingCampaign;
        $data = $request->validate([
            'advertiser' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'url:https', 'max:500', function ($attribute, $value, $fail) {
                if (parse_url($value, PHP_URL_USER) !== null || parse_url($value, PHP_URL_PASS) !== null) {
                    $fail('Saisissez une URL HTTPS sans identifiants.');
                }
            }],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'active' => ['required', 'boolean'],
        ]);
        foreach (['starts_at', 'ends_at'] as $field) {
            $data[$field] = CarbonImmutable::parse($data[$field], config('marketplace.timezone'))->setTimezone(config('app.timezone'));
        }
        DB::transaction(function () use ($data, $campaign, $request, $audit) {
            if (! $campaign->exists) {
                $campaign->forceFill(['reference' => (string) Str::ulid()]);
            }
            $campaign->fill($data)->save();
            $audit->record($request->user()->id, 'campaign.saved', 'advertising_campaign', $campaign->id, []);
        });

        return redirect()->route('monetization.index', ['section' => 'campaigns'])->with('status', 'Campagne enregistrée.');
    }

    public function click(Request $request, AdvertisingCampaign $campaign, Advertising $advertising)
    {
        $campaign = AdvertisingCampaign::running()->findOrFail($campaign->id);
        $advertising->click($campaign);

        $headers = ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer'];
        if (in_array('text/html', $request->getAcceptableContentTypes(), true)) {
            return response()->view('components.external-link', [
                'title' => 'Ouvrir le site de l’annonceur',
                'destination' => $campaign->destination,
                'back' => route('home'),
            ], headers: $headers);
        }

        return redirect()->away($campaign->destination, 303, $headers);
    }

    public function payment(PaymentTransaction $payment)
    {
        $events = DB::table('payment_events')->where('payment_transaction_id', $payment->id)->latest('id')->paginate(30);
        $decisions = DB::table('audit_logs')->where('subject_type', 'payment_transaction')->where('subject_id', $payment->id)
            ->latest('id')->limit(30)->get();

        return response()->view('payments.journal', compact('payment', 'events', 'decisions'))->header('Cache-Control', 'private, no-store');
    }

    public function refund(Request $request, PaymentTransaction $payment, PaymentService $payments, SandboxPaymentProvider $provider, AuditLog $audit)
    {
        abort_unless($payment->provider === $provider->code(), 404);
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:'.$payment->amount],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'request_key' => ['required', 'uuid'],
        ]);
        DB::transaction(function () use ($request, $payment, $payments, $provider, $audit, $data) {
            $payment = PaymentTransaction::lockForUpdate()->findOrFail($payment->id);
            $duplicate = DB::table('payment_events')->where('provider', $provider->code())->where('event_id', $data['request_key'])->first();
            if ($duplicate) {
                [$body] = $provider->event($payment, 'refunded', (int) $data['amount'], $data['request_key']);
                abort_unless($duplicate->payment_transaction_id === $payment->id && $duplicate->type === 'refunded'
                    && hash_equals($duplicate->payload_hash, hash('sha256', $body)), 409);

                return;
            }
            [$body, $signature] = $provider->event($payment, 'refunded', (int) $data['amount'], $data['request_key']);
            $payments->confirm($provider, $body, $signature);
            $audit->record($request->user()->id, 'payment.refunded', 'payment_transaction', $payment->id, ['amount' => $data['amount'], 'reason' => $data['reason']]);
        }, 3);

        return back()->with('status', 'Remboursement simulé enregistré.');
    }
}

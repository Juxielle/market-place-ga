<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\PaymentTransaction;
use App\Models\ProfessionalProfile;
use App\Models\PromotionPlan;
use App\Models\User;
use App\Services\Payments\PaymentProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use JsonException;

class PaymentService
{
    public function checkout(PaymentProvider $provider, User $user, int $planId, ?int $listingId, string $key): PaymentTransaction
    {
        abort_unless($provider->available(), 404);

        return DB::transaction(function () use ($provider, $user, $planId, $listingId, $key) {
            User::lockForUpdate()->findOrFail($user->id);
            $existing = PaymentTransaction::where('user_id', $user->id)->where('request_key', $key)->first();
            if ($existing) {
                abort_unless($existing->promotion_plan_id === $planId && $existing->listing_id === $listingId, 409);

                return $existing;
            }

            $plan = PromotionPlan::where('active', true)->findOrFail($planId);
            $listing = $listingId ? Listing::visible()->where('owner_id', $user->id)->findOrFail($listingId) : null;
            abort_unless($plan->kind === 'promotion' ? $listing !== null : $listing === null
                && ProfessionalProfile::where('user_id', $user->id)->exists(), 422);
            abort_unless($plan->price > 0 && $plan->duration_days > 0, 422);

            return PaymentTransaction::forceCreate([
                'reference' => (string) Str::ulid(), 'request_key' => $key, 'user_id' => $user->id,
                'promotion_plan_id' => $plan->id, 'listing_id' => $listing?->id,
                'amount' => $plan->price, 'currency' => $plan->currency, 'provider' => $provider->code(),
                'offer' => $plan->only(['code', 'name', 'kind', 'duration_days', 'quota', 'benefits', 'updated_at']),
                'expires_at' => now()->addMinutes(30),
            ]);
        }, 3);
    }

    public function confirm(PaymentProvider $provider, string $body, string $signature): void
    {
        abort_unless($provider->authentic($body, $signature), 401);
        try {
            $payload = json_decode($body, true, 12, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            abort(422);
        }
        abort_unless(is_array($payload), 422);
        $validator = Validator::make($payload, [
            'id' => ['required', 'string', 'max:100'],
            'reference' => ['required', 'ulid'],
            'type' => ['required', 'in:paid,failed,refunded'],
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'size:3'],
            'refund' => ['required_if:type,refunded', 'nullable', 'integer', 'min:1'],
        ]);
        abort_if($validator->fails(), 422);
        $data = $validator->validated();
        $hash = hash('sha256', $body);

        DB::transaction(function () use ($provider, $data, $hash) {
            $payment = PaymentTransaction::where('reference', $data['reference'])->where('provider', $provider->code())->lockForUpdate()->firstOrFail();
            abort_unless((int) $data['amount'] === $payment->amount && $data['currency'] === $payment->currency, 422);
            $events = DB::table('payment_events');
            $inserted = $events->insertOrIgnore([
                'payment_transaction_id' => $payment->id, 'provider' => $provider->code(),
                'event_id' => $data['id'], 'type' => $data['type'], 'payload_hash' => $hash,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if (! $inserted) {
                $recorded = $events->where('provider', $provider->code())->where('event_id', $data['id'])->value('payload_hash');
                abort_unless($recorded && hash_equals($recorded, $hash), 409);

                return;
            }

            match ($data['type']) {
                'paid' => $this->paid($payment),
                'failed' => $payment->status === 'pending' ? $payment->forceFill(['status' => 'failed'])->save() : null,
                'refunded' => $this->refund($payment, (int) $data['refund']),
            };
        }, 3);
    }

    private function paid(PaymentTransaction $payment): void
    {
        if ($payment->status !== 'pending') {
            if (in_array($payment->status, ['failed', 'expired'], true)) {
                $payment->forceFill(['status' => 'review'])->save();
            }

            return;
        }

        $user = User::lockForUpdate()->findOrFail($payment->user_id);
        $eligible = $payment->listing_id
            ? Listing::visible()->where('owner_id', $user->id)->lockForUpdate()->find($payment->listing_id)
            : ProfessionalProfile::where('user_id', $user->id)->exists();
        if (! $payment->expires_at->isFuture() || ! $eligible || $user->suspended_at) {
            $payment->forceFill(['status' => 'review'])->save();

            return;
        }

        $start = now();
        $table = $payment->listing_id ? 'listing_promotions' : 'subscriptions';
        $target = $payment->listing_id ? ['listing_id' => $payment->listing_id] : ['user_id' => $payment->user_id];
        DB::table($table)->insert($target + [
            'payment_transaction_id' => $payment->id, 'starts_at' => $start,
            'ends_at' => $start->copy()->addDays($payment->offer['duration_days']),
            'created_at' => $start, 'updated_at' => $start,
        ]);
        $payment->forceFill(['status' => 'paid'])->save();
    }

    private function refund(PaymentTransaction $payment, int $amount): void
    {
        $sum = $payment->refunded_amount + $amount;
        abort_unless(in_array($payment->status, ['paid', 'partially_refunded', 'review'], true) && $sum <= $payment->amount, 409);
        $full = $sum === $payment->amount;
        $payment->forceFill(['refunded_amount' => $sum, 'status' => $full ? 'refunded' : 'partially_refunded'])->save();
        if ($full) {
            DB::table($payment->listing_id ? 'listing_promotions' : 'subscriptions')
                ->where('payment_transaction_id', $payment->id)->update(['revoked_at' => now(), 'updated_at' => now()]);
        }
    }
}

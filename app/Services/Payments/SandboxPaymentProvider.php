<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Support\Str;

class SandboxPaymentProvider implements PaymentProvider
{
    public function code(): string
    {
        return 'sandbox';
    }

    public function available(): bool
    {
        return app()->environment('local', 'testing') && (bool) config('app.key');
    }

    public function authentic(string $body, string $signature): bool
    {
        return $this->available() && hash_equals($this->sign($body), $signature);
    }

    public function event(PaymentTransaction $payment, string $type, ?int $refund = null, ?string $eventId = null): array
    {
        abort_unless($this->available(), 404);
        $body = json_encode([
            'id' => $eventId ?? (string) Str::uuid(),
            'reference' => $payment->reference,
            'type' => $type,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'refund' => $refund,
        ], JSON_THROW_ON_ERROR);

        return [$body, $this->sign($body)];
    }

    private function sign(string $body): string
    {
        return hash_hmac('sha256', "marketplace:sandbox:v1\n".$body, config('app.key'));
    }
}

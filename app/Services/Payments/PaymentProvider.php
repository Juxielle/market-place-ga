<?php

namespace App\Services\Payments;

interface PaymentProvider
{
    public function code(): string;

    public function available(): bool;

    public function authentic(string $body, string $signature): bool;
}

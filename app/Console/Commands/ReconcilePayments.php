<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcilePayments extends Command
{
    protected $signature = 'marketplace:reconcile-payments';

    protected $description = 'Expire les paiements en attente et repère les écarts entre paiements et avantages';

    public function handle(): int
    {
        $expired = DB::table('payment_transactions')->where('status', 'pending')->where('expires_at', '<=', now())
            ->orderBy('id')->limit(250)->update(['status' => 'expired', 'updated_at' => now()]);
        $this->info("Paiements expirés lors de ce passage : {$expired}");

        $rows = DB::table('payment_transactions as payments')
            ->leftJoin('listing_promotions as promotions', 'promotions.payment_transaction_id', '=', 'payments.id')
            ->leftJoin('subscriptions', 'subscriptions.payment_transaction_id', '=', 'payments.id')
            ->where(function ($query) {
                $query->where('payments.status', 'review')
                    ->orWhere(fn ($paid) => $paid->where('payments.status', 'paid')->whereNull('promotions.id')->whereNull('subscriptions.id'))
                    ->orWhere(fn ($refund) => $refund->where('payments.status', 'refunded')
                        ->where(fn ($active) => $active->where(fn ($promotion) => $promotion->whereNotNull('promotions.id')->whereNull('promotions.revoked_at'))
                            ->orWhere(fn ($subscription) => $subscription->whereNotNull('subscriptions.id')->whereNull('subscriptions.revoked_at'))));
            })
            ->orderBy('payments.id')->limit(100)->get(['payments.reference', 'payments.provider', 'payments.status', 'payments.amount', 'payments.currency']);
        if ($rows->isEmpty()) {
            $this->info('Aucun écart dans le journal local.');

            return self::SUCCESS;
        }
        $this->table(['Référence', 'Fournisseur', 'État', 'Montant', 'Devise'], $rows->map(fn ($row) => (array) $row)->all());

        return self::FAILURE;
    }
}

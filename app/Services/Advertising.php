<?php

namespace App\Services;

use App\Models\AdvertisingCampaign;
use Illuminate\Support\Facades\DB;

class Advertising
{
    public function impression(): ?AdvertisingCampaign
    {
        $campaign = AdvertisingCampaign::running()->latest('starts_at')->orderByDesc('id')->first();
        if ($campaign) {
            $this->count($campaign, 'advertising_impressions');
        }

        return $campaign;
    }

    public function click(AdvertisingCampaign $campaign): void
    {
        $this->count($campaign, 'advertising_clicks');
    }

    private function count(AdvertisingCampaign $campaign, string $table): void
    {
        DB::table($table)->upsert([
            'advertising_campaign_id' => $campaign->id,
            'day' => now(config('marketplace.timezone'))->toDateString(),
            'total' => 1,
        ], ['advertising_campaign_id', 'day'], ['total' => DB::raw($table.'.total + 1')]);
    }
}

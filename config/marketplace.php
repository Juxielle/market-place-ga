<?php

return [
    'country' => 'GA',
    'indexable' => (bool) env('MARKETPLACE_INDEXABLE', false),
    'currency' => 'XAF',
    'timezone' => 'Africa/Libreville',
    'listing_lifetime_days' => 30,
    'collection_reminder_days' => max(1, (int) env('MARKETPLACE_COLLECTION_REMINDER_DAYS', 7)),
    'free_offers' => (bool) env('MARKETPLACE_FREE_OFFERS', false),
    'max_listing_images' => 6,
];

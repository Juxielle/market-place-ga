<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 100);
            $table->string('kind', 20);
            $table->unsignedInteger('price');
            $table->char('currency', 3);
            $table->unsignedSmallInteger('duration_days');
            $table->unsignedInteger('quota')->nullable();
            $table->text('benefits')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->ulid('reference')->unique();
            $table->uuid('request_key');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('promotion_plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('provider', 30);
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('amount');
            $table->unsignedInteger('refunded_amount')->default(0);
            $table->char('currency', 3);
            $table->json('offer');
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['user_id', 'request_key']);
            $table->index(['status', 'expires_at']);
        });
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_transaction_id')->constrained()->restrictOnDelete();
            $table->string('provider', 30);
            $table->string('event_id', 100);
            $table->string('type', 25);
            $table->char('payload_hash', 64);
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
        });

        foreach (['listing_promotions', 'subscriptions'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->foreignId('payment_transaction_id')->unique()->constrained()->restrictOnDelete();
                if ($name === 'listing_promotions') {
                    $table->foreignId('listing_id')->constrained()->restrictOnDelete();
                    $table->index(['listing_id', 'ends_at']);
                } else {
                    $table->foreignId('user_id')->constrained()->restrictOnDelete();
                    $table->index(['user_id', 'ends_at']);
                }
                $table->timestamp('starts_at');
                $table->timestamp('ends_at');
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::create('advertising_campaigns', function (Blueprint $table) {
            $table->id();
            $table->ulid('reference')->unique();
            $table->string('advertiser', 120);
            $table->string('title', 120);
            $table->string('destination', 500);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('active')->default(false);
            $table->timestamps();
            $table->index(['active', 'starts_at', 'ends_at']);
        });
        foreach (['advertising_impressions', 'advertising_clicks'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->foreignId('advertising_campaign_id')->constrained()->restrictOnDelete();
                $table->date('day');
                $table->unsignedBigInteger('total')->default(0);
                $table->primary(['advertising_campaign_id', 'day']);
            });
        }
    }

    public function down(): void
    {
        foreach (['advertising_clicks', 'advertising_impressions', 'advertising_campaigns', 'subscriptions', 'listing_promotions', 'payment_events', 'payment_transactions', 'promotion_plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

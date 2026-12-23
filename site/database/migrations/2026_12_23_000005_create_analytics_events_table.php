<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_name', 80)->index();
            $table->string('page_key', 80)->nullable()->index();
            $table->string('page_path')->nullable()->index();
            $table->string('page_location', 500)->nullable();
            $table->string('page_title')->nullable();
            $table->string('locale', 10)->nullable()->index();
            $table->string('session_key', 128)->nullable()->index();
            $table->string('visitor_id', 128)->nullable()->index();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('source', 50)->default('site')->index();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->string('country_code', 2)->nullable()->index();
            $table->string('country_name', 80)->nullable();
            $table->string('city', 120)->nullable()->index();
            $table->string('timezone', 64)->nullable()->index();
            $table->string('browser', 80)->nullable()->index();
            $table->string('os', 80)->nullable();
            $table->string('device_type', 20)->nullable()->index();
            $table->boolean('is_returning')->default(false)->index();
            $table->string('referrer', 500)->nullable();
            $table->string('referrer_host')->nullable()->index();
            $table->string('traffic_source', 80)->nullable()->index();
            $table->string('utm_source', 120)->nullable()->index();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('utm_content', 120)->nullable();
            $table->string('utm_term', 120)->nullable();
            $table->json('payload')->nullable();
            $table->json('consent_preferences')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
            $table->index(['event_name', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
    }
};

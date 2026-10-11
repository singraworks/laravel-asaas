<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Every event the webhook endpoint accepts, stored before Asaas gets its
 * 200, and how far its handling got. See Webhooks\ReceivedWebhook.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asaas_received_webhooks', static function (Blueprint $table): void {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('event');
            $table->string('account')->nullable();
            $table->json('payload');
            $table->string('status')->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->text('exception')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asaas_received_webhooks');
    }
};

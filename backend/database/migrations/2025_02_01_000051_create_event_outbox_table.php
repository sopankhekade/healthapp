<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('channel_type', 20); // user, order, staff, vendor
            $table->string('channel_key', 100); // id or team name
            $table->string('event_type', 80);   // OrderStatusUpdated, RxReviewUpdated, etc.
            $table->json('payload');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('event_outbox', function (Blueprint $table) {
            $table->index(['sent_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_outbox');
    }
};

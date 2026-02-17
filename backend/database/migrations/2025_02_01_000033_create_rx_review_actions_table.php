<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rx_review_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rx_review_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action', 30); // approved, rejected
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('rx_review_actions', function (Blueprint $table) {
            $table->index('rx_review_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rx_review_actions');
    }
};

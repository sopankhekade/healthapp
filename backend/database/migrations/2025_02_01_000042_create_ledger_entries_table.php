<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->string('reference_type', 100); // order, payment, refund
            $table->unsignedBigInteger('reference_id');
            $table->string('party_type', 50); // user, pharmacy, lab, platform
            $table->unsignedBigInteger('party_id');
            $table->string('entry_type', 20); // debit, credit
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('INR');
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->index(['reference_type', 'reference_id']);
            $table->index(['party_type', 'party_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};

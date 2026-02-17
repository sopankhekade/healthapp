<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_sla', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('fulfillment_hours')->default(24); // hours to dispatch
            $table->unsignedSmallInteger('delivery_sla_hours')->nullable(); // delivery partner SLA
            $table->decimal('min_order_amount', 10, 2)->nullable();
            $table->timestamps();
        });

        Schema::table('pharmacy_sla', function (Blueprint $table) {
            $table->unique('pharmacy_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_sla');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sub_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pharmacy_inventory_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('qty_reserved');
            $table->string('status', 20)->default('reserved'); // reserved, committed, released
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });

        Schema::table('inventory_reservations', function (Blueprint $table) {
            $table->index(['order_id', 'status']);
            $table->index(['pharmacy_inventory_batch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_reservations');
    }
};

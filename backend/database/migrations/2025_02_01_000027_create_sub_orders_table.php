<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('partner_type', 20); // pharmacy, lab
            $table->foreignId('pharmacy_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lab_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sub_order_number', 50)->unique();
            $table->string('status', 30)->default('pending');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('shipping_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::table('sub_orders', function (Blueprint $table) {
            $table->index('order_id');
            $table->index(['partner_type', 'pharmacy_id']);
            $table->index(['partner_type', 'lab_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_orders');
    }
};

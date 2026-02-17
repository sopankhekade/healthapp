<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('batch_no', 100);
            $table->date('expiry_date');
            $table->unsignedInteger('qty')->default(0);
            $table->decimal('mrp', 12, 2);
            $table->decimal('sale_price', 12, 2);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('pharmacy_inventory_batches', function (Blueprint $table) {
            $table->unique(['pharmacy_id', 'product_id', 'batch_no']);
            $table->index(['pharmacy_id', 'product_id']);
            $table->index('expiry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_inventory_batches');
    }
};

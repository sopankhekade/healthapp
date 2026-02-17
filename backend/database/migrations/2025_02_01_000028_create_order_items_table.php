<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pharmacy_inventory_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_type', 30)->default('product'); // product, lab_test, lab_package
            $table->unsignedBigInteger('item_id')->nullable(); // polymorphic for lab_test_id etc.
            $table->string('name');
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 12, 2);
            $table->timestamps();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->index('sub_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};

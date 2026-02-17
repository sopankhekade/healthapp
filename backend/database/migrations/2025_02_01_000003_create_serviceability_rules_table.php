<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serviceability_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pincode_id')->nullable()->constrained()->nullOnDelete();
            $table->string('rule_type', 50); // e.g. 'delivery', 'lab_collection'
            $table->json('config')->nullable(); // min_order, delivery_days, etc.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('serviceability_rules', function (Blueprint $table) {
            $table->index(['city_id', 'rule_type']);
            $table->index(['pincode_id', 'rule_type']);
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serviceability_rules');
    }
};

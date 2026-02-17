<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_test_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lab_package_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('price', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::table('lab_booking_items', function (Blueprint $table) {
            $table->index('lab_booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_booking_items');
    }
};

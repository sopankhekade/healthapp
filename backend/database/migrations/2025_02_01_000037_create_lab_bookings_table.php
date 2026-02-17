<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sub_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->string('booking_number', 50)->unique();
            $table->string('status', 30)->default('pending'); // pending, sample_collected, processing, report_ready, completed
            $table->decimal('amount', 12, 2)->default(0);
            $table->date('scheduled_date')->nullable();
            $table->timestamps();
        });

        Schema::table('lab_bookings', function (Blueprint $table) {
            $table->index('user_id');
            $table->index(['lab_id', 'status']);
            $table->index('scheduled_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_bookings');
    }
};

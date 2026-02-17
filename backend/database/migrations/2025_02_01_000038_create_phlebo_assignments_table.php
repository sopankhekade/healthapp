<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phlebo_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_user_id')->constrained('staff_users')->cascadeOnDelete();
            $table->string('status', 30)->default('assigned'); // assigned, completed, cancelled
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('phlebo_assignments', function (Blueprint $table) {
            $table->index('lab_booking_id');
            $table->index('staff_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phlebo_assignments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pharmacy_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('lab_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('active');
            $table->timestamps();
        });

        Schema::table('staff_users', function (Blueprint $table) {
            $table->unique(['user_id', 'pharmacy_id', 'lab_id'], 'staff_users_user_pharmacy_lab_unique');
            $table->index('pharmacy_id');
            $table->index('lab_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_users');
    }
};

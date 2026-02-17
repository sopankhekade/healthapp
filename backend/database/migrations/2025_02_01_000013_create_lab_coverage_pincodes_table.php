<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_coverage_pincodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pincode_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::table('lab_coverage_pincodes', function (Blueprint $table) {
            $table->unique(['lab_id', 'pincode_id']);
            $table->index('pincode_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_coverage_pincodes');
    }
};

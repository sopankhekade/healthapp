<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_sla', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('report_tat_hours')->default(48); // turnaround time
            $table->unsignedSmallInteger('home_collection_sla_hours')->nullable();
            $table->timestamps();
        });

        Schema::table('lab_sla', function (Blueprint $table) {
            $table->unique('lab_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_sla');
    }
};

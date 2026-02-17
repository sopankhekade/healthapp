<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pincodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->string('pincode', 10);
            $table->string('area')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('pincodes', function (Blueprint $table) {
            $table->unique(['city_id', 'pincode']);
            $table->index('pincode');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pincodes');
    }
};

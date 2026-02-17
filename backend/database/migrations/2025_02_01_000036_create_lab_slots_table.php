<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('capacity')->default(1);
            $table->unsignedInteger('booked')->default(0);
            $table->string('slot_type', 30)->default('home_collection'); // home_collection, walk_in
            $table->timestamps();
        });

        Schema::table('lab_slots', function (Blueprint $table) {
            $table->index(['lab_id', 'date']);
            $table->unique(['lab_id', 'date', 'start_time', 'slot_type'], 'lab_slots_lab_date_time_type_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_slots');
    }
};

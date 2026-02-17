<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_test_id')->nullable()->constrained()->nullOnDelete();
            $table->string('s3_key');
            $table->string('mime_type', 100)->nullable();
            $table->string('report_type', 30)->default('pdf'); // pdf, image
            $table->timestamp('uploaded_at')->useCurrent();
        });

        Schema::table('lab_reports', function (Blueprint $table) {
            $table->index('lab_booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_reports');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_kyc_docs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $table->string('doc_type', 50); // license, gst, etc.
            $table->string('s3_key');
            $table->string('mime_type', 100)->nullable();
            $table->string('status', 30)->default('pending'); // pending, verified, rejected
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::table('pharmacy_kyc_docs', function (Blueprint $table) {
            $table->index(['pharmacy_id', 'doc_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_kyc_docs');
    }
};

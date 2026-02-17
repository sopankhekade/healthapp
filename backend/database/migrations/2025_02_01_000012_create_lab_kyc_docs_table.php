<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_kyc_docs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->string('doc_type', 50);
            $table->string('s3_key');
            $table->string('mime_type', 100)->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::table('lab_kyc_docs', function (Blueprint $table) {
            $table->index(['lab_id', 'doc_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_kyc_docs');
    }
};

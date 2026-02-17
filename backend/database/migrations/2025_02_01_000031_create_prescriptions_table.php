<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('s3_key');
            $table->string('mime_type', 100)->nullable();
            $table->string('status', 30)->default('uploaded'); // uploaded, verified, rejected
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->index('user_id');
            $table->index('order_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};

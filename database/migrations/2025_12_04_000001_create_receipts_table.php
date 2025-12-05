<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->onDelete('cascade');
            $table->string('filename');
            $table->string('path');
            $table->string('file_hash')->unique(); // untuk mendeteksi duplicate
            $table->integer('file_size'); // dalam bytes
            $table->timestamp('generated_at');
            $table->timestamps();

            // Index untuk performance
            $table->index('transaction_id');
            $table->index('file_hash');
            $table->index('generated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
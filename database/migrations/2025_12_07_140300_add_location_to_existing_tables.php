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
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('location_id')->after('id')->constrained()->onDelete('cascade');
            $table->index(['location_id', 'name']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('location_id')->after('id')->constrained()->onDelete('cascade');
            $table->index(['location_id', 'name']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('location_id')->after('id')->constrained()->onDelete('cascade');
            $table->index(['location_id', 'created_at']);
        });

        Schema::table('stock_logs', function (Blueprint $table) {
            $table->foreignId('location_id')->after('id')->constrained()->onDelete('cascade');
            $table->index(['location_id', 'created_at']);
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->foreignId('location_id')->after('id')->constrained()->onDelete('cascade');
            $table->index(['location_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropColumn('location_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropColumn('location_id');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropColumn('location_id');
        });

        Schema::table('stock_logs', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropColumn('location_id');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropColumn('location_id');
        });
    }
};
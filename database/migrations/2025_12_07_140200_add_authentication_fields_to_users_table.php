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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('avatar')->nullable()->after('phone');
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active')->after('avatar');
            $table->timestamp('last_login')->nullable()->after('email_verified_at');
            $table->integer('failed_login_attempts')->default(0)->after('last_login');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            $table->string('two_factor_secret')->nullable()->after('locked_until');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
            
            $table->index(['status', 'email']);
            $table->index(['last_login']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'avatar', 
                'status',
                'last_login',
                'failed_login_attempts',
                'locked_until',
                'two_factor_secret',
                'two_factor_confirmed_at'
            ]);
        });
    }
};
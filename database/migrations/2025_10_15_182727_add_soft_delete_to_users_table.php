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
            $table->boolean('active')->nullable(false)->default(true)->after('remember_token');
            $table->enum('status', ['confirmed', 'pending', 'suspended'])->default('pending')->after('active');
            $table->softDeletes();

            $table->unique(['email', 'active', 'ecosystem_id']);
            $table->dropUnique(['email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unique(['email']);
            $table->dropUnique(['email', 'active', 'ecosystem_id']);
            $table->dropColumn('active');
            $table->dropColumn('status');
            $table->dropSoftDeletes();
        });
    }
};

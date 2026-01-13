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
        Schema::disableForeignKeyConstraints();

        Schema::create('ecosystems', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable(false)->unique();
            $table->string('description')->nullable();
            $table->json('branding')->nullable(false)->comment('Branding settings like: brand name, logo, help email, domain, etc');
            $table->json('front_config')->nullable();
            $table->string('hostname')->nullable()->unique();

            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('ecosystem_id')->after('id')->nullable(false)->default(1);
            $table->foreign('ecosystem_id')->references('id')->on('ecosystems');
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['ecosystem_id']);
            $table->dropColumn('ecosystem_id');
        });

        Schema::dropIfExists('ecosystems');
    }
};

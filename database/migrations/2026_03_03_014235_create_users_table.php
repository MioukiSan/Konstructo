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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('hub_user_id')->nullable()->unique();
            $table->json('hub_roles')->nullable();
            $table->timestamp('migration_verified_at')->nullable();

            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('middle_name', 100)->nullable();
            $table->string('suffix', 50)->nullable();

            $table->string('phone_number', 11)->nullable();
            $table->string('email', 255)->unique();

            $table->string('zip_code', 10)->nullable();
            $table->text('address')->nullable();

            $table->string('username', 100)->unique();
            $table->string('password')->nullable();

            $table->timestamp('email_verified_at')->nullable();

            $table->rememberToken();
            $table->timestamps();

            $table->index(['first_name', 'last_name']);
            $table->index('email');
            $table->index('username');
            $table->index('phone_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
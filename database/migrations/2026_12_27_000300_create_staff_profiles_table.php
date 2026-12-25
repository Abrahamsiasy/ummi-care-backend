<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('staff_number', 20)->unique();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->string('sex', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->foreignId('cadre_id')->nullable()->constrained('staff_cadres')->restrictOnDelete();
            $table->string('qualification', 150)->nullable();
            $table->unsignedTinyInteger('years_of_experience')->nullable();
            $table->string('employment_type', 20)->nullable();
            $table->foreignId('partner_organization_id')->nullable()->constrained('partner_organizations')->restrictOnDelete();
            $table->date('date_joined')->nullable();
            $table->date('date_left')->nullable();
            $table->json('languages_spoken')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('address', 255)->nullable();
            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('cadre_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_profiles');
    }
};

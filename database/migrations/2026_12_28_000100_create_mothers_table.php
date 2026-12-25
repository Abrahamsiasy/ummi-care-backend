<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mothers', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('mother_number', 30)->nullable()->unique();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->date('date_of_birth')->nullable();
            $table->unsignedTinyInteger('age_years_at_registration')->nullable();
            $table->boolean('dob_estimated')->default(false);
            $table->text('phone')->nullable();
            $table->char('phone_hash', 64)->nullable()->index();
            $table->string('phone_type', 20);
            $table->string('phone_owner', 20)->nullable();
            $table->string('alternate_contact_name', 150)->nullable();
            $table->string('alternate_contact_relationship', 50)->nullable();
            $table->text('alternate_contact_phone')->nullable();
            $table->string('preferred_language_code', 10);
            $table->boolean('can_read_sms')->default(true);
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $table->string('village', 150)->nullable();
            $table->text('home_directions')->nullable();
            $table->text('home_latitude')->nullable();
            $table->text('home_longitude')->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->string('education_level', 20)->nullable();
            $table->unsignedTinyInteger('household_size')->nullable();
            $table->string('blood_group', 20)->default('unknown');
            $table->boolean('no_known_allergies')->default(false);
            $table->foreignId('facility_id')->constrained('facilities')->restrictOnDelete();
            $table->foreignId('primary_midwife_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->date('registration_date');
            $table->string('registration_channel', 30);
            $table->foreignId('registered_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->default('active');
            $table->timestamp('status_changed_at')->nullable();
            $table->date('deceased_date')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_high_risk')->default(false);
            $table->timestamp('history_recorded_at')->nullable();
            $table->foreignId('not_duplicate_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index('facility_id');
            $table->index('primary_midwife_id');
            $table->index('area_id');
            $table->index('status');
            $table->index('is_high_risk');
            $table->index(['last_name', 'first_name']);
            $table->foreign('preferred_language_code')->references('code')->on('languages')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mothers');
    }
};

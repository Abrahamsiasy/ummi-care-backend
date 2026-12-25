<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('babies', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('baby_number', 40)->nullable();
            $table->foreignId('mother_id')->constrained('mothers')->restrictOnDelete();
            $table->foreignId('delivery_id')->constrained('deliveries')->restrictOnDelete();
            $table->unsignedTinyInteger('birth_order');
            $table->string('birth_outcome', 20);
            $table->string('first_name', 80)->nullable();
            $table->string('last_name', 80)->nullable();
            $table->string('sex', 20);
            $table->date('birth_date');
            $table->time('birth_time')->nullable();
            $table->unsignedTinyInteger('gestation_weeks_at_birth');
            $table->boolean('is_preterm')->default(false);
            $table->unsignedSmallInteger('birth_weight_g')->nullable();
            $table->boolean('is_low_birth_weight')->nullable();
            $table->decimal('birth_length_cm', 4, 1)->nullable();
            $table->decimal('head_circumference_cm', 4, 1)->nullable();
            $table->unsignedTinyInteger('apgar_1min')->nullable();
            $table->unsignedTinyInteger('apgar_5min')->nullable();
            $table->boolean('cried_at_birth')->nullable();
            $table->boolean('needed_resuscitation')->nullable();
            $table->boolean('breastfed_within_1_hour')->nullable();
            $table->boolean('birth_defects_present')->default(false);
            $table->string('current_feeding_type', 40)->nullable();
            $table->boolean('no_known_allergies')->default(false);
            $table->string('status', 30);
            $table->date('death_date')->nullable();
            $table->text('death_cause')->nullable();
            $table->string('caregiver_name', 150)->nullable();
            $table->string('caregiver_relationship', 50)->nullable();
            $table->text('caregiver_phone')->nullable();
            $table->char('caregiver_phone_hash', 64)->nullable()->index();
            $table->boolean('birth_registration_done')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index('baby_number');
            $table->index('mother_id');
            $table->index('delivery_id');
            $table->index('status');
            $table->index('sex');
            $table->index('is_preterm');
            $table->index('is_low_birth_weight');
            $table->index(['delivery_id', 'birth_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('babies');
    }
};

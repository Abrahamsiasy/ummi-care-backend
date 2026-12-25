<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('visit_type', 20);
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('mother_id')->constrained('mothers')->restrictOnDelete();
            $table->foreignId('baby_id')->nullable()->constrained('babies')->restrictOnDelete();
            $table->foreignId('pregnancy_id')->nullable()->constrained('pregnancies')->restrictOnDelete();
            $table->foreignId('schedule_item_id')->nullable()->constrained('schedule_items')->restrictOnDelete();
            $table->char('visit_group_uuid', 36)->nullable();
            $table->date('visit_date');
            $table->time('visit_time')->nullable();
            $table->string('location_type', 20);
            $table->foreignId('facility_id')->nullable()->constrained('facilities')->restrictOnDelete();
            $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('performed_by_name', 150)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('client_recorded_at')->nullable();
            // device_id is added in module 10.
            $table->unsignedTinyInteger('gestation_weeks')->nullable();
            $table->smallInteger('days_since_delivery')->nullable();
            $table->smallInteger('baby_age_days')->nullable();
            $table->boolean('has_danger_signs')->default(false);
            $table->boolean('has_alerts')->default(false);
            $table->text('advice_given')->nullable();
            $table->json('counselling_topics')->nullable();
            $table->date('next_visit_date')->nullable();
            $table->boolean('recorded_late')->default(false);
            $table->boolean('is_possible_duplicate')->default(false);
            $table->foreignId('duplicate_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('duplicate_reviewed_at')->nullable();
            $table->dateTime('amended_at')->nullable();
            $table->foreignId('amended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('amendment_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_type', 'subject_id']);
            $table->index('mother_id');
            $table->index('baby_id');
            $table->index('pregnancy_id');
            $table->index('visit_date');
            $table->index('facility_id');
            $table->index('schedule_item_id');
            $table->index('visit_group_uuid');
            $table->index('is_possible_duplicate');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};

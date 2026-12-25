<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pregnancies', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('mother_id')->constrained('mothers')->restrictOnDelete();
            $table->unsignedTinyInteger('pregnancy_number');
            $table->date('lmp_date')->nullable();
            $table->boolean('lmp_certain')->default(false);
            $table->date('edd_date');
            $table->string('edd_method', 30);
            $table->unsignedTinyInteger('gestation_weeks_at_registration');
            $table->unsignedTinyInteger('fetuses_count')->default(1);
            $table->string('planned_delivery_place', 20)->default('undecided');
            $table->foreignId('planned_facility_id')->nullable()->constrained('facilities')->restrictOnDelete();
            $table->string('risk_level', 20)->default('normal');
            $table->string('risk_source', 20)->default('auto');
            $table->string('risk_override_reason', 255)->nullable();
            $table->foreignId('risk_overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('risk_reviewed_at')->nullable();
            $table->string('status', 30)->default('active');
            $table->string('ended_reason', 20)->nullable();
            $table->date('outcome_date')->nullable();
            $table->foreignId('schedule_template_id')->nullable()->constrained('schedule_templates')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['mother_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pregnancies');
    }
};

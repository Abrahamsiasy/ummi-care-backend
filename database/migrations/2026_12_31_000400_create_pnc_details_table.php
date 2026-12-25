<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pnc_details', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('visit_id')->unique()->constrained('visits')->restrictOnDelete();
            $table->smallInteger('bp_systolic')->nullable();
            $table->smallInteger('bp_diastolic')->nullable();
            $table->smallInteger('pulse_bpm')->nullable();
            $table->decimal('temperature_c', 3, 1)->nullable();
            $table->string('bleeding', 20)->nullable();
            $table->string('wound_status', 20)->nullable();
            $table->string('breast_condition', 30)->nullable();
            $table->string('breastfeeding', 40)->nullable();
            $table->boolean('mood_concern')->nullable();
            $table->text('mood_notes')->nullable();
            $table->boolean('family_planning_counselled')->nullable();
            $table->text('family_planning_method')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pnc_details');
    }
};

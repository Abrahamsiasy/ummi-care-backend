<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anc_details', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('visit_id')->unique()->constrained('visits')->restrictOnDelete();
            $table->smallInteger('bp_systolic')->nullable();
            $table->smallInteger('bp_diastolic')->nullable();
            $table->smallInteger('pulse_bpm')->nullable();
            $table->decimal('temperature_c', 3, 1)->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('height_cm', 4, 1)->nullable();
            $table->decimal('muac_cm', 4, 1)->nullable();
            $table->decimal('fundal_height_cm', 4, 1)->nullable();
            $table->string('oedema', 20)->nullable();
            $table->boolean('pallor')->nullable();
            $table->boolean('birth_plan_discussed')->nullable();
            $table->boolean('uses_bed_net')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anc_details');
    }
};

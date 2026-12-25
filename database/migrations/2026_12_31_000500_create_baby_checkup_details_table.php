<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baby_checkup_details', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('visit_id')->unique()->constrained('visits')->restrictOnDelete();
            $table->decimal('temperature_c', 3, 1)->nullable();
            $table->smallInteger('respiratory_rate')->nullable();
            $table->smallInteger('heart_rate_bpm')->nullable();
            $table->string('feeding_type', 40);
            $table->string('feeding_problems', 255)->nullable();
            $table->string('umbilical_cord', 30)->nullable();
            $table->string('jaundice', 30)->nullable();
            $table->string('skin_problems', 255)->nullable();
            $table->text('development_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baby_checkup_details');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('growth_measurements', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('baby_id')->constrained('babies')->restrictOnDelete();
            $table->date('measured_on');
            $table->unsignedSmallInteger('age_days');
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('length_cm', 4, 1)->nullable();
            $table->decimal('head_circumference_cm', 4, 1)->nullable();
            $table->decimal('muac_cm', 4, 1)->nullable();
            $table->string('source', 30);
            $table->foreignId('measured_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->decimal('weight_for_age_z', 4, 2)->nullable();
            $table->decimal('length_for_age_z', 4, 2)->nullable();
            $table->decimal('weight_for_length_z', 4, 2)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index('baby_id');
            $table->index('measured_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('growth_measurements');
    }
};

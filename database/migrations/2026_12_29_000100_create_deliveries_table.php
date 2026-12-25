<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('pregnancy_id')->constrained('pregnancies')->restrictOnDelete();
            $table->foreignId('mother_id')->constrained('mothers')->restrictOnDelete();
            $table->date('delivery_date');
            $table->time('delivery_time')->nullable();
            $table->string('place_type', 20);
            $table->foreignId('facility_id')->nullable()->constrained('facilities')->restrictOnDelete();
            $table->string('place_other_text', 150)->nullable();
            $table->string('attendant_type', 40);
            $table->foreignId('attended_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('attendant_name', 150)->nullable();
            $table->string('delivery_mode', 30);
            $table->decimal('labour_duration_hours', 4, 1)->nullable();
            $table->unsignedSmallInteger('estimated_blood_loss_ml')->nullable();
            $table->boolean('placenta_complete')->nullable();
            $table->unsignedTinyInteger('babies_born_count');
            $table->string('mother_outcome', 20);
            $table->date('mother_death_date')->nullable();
            $table->string('source', 30);
            $table->boolean('recorded_late')->default(false);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index('pregnancy_id');
            $table->index('mother_id');
            $table->index('delivery_date');
            $table->index('facility_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};

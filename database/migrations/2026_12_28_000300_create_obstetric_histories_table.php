<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obstetric_histories', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('mother_id')->unique()->constrained('mothers')->restrictOnDelete();
            $table->unsignedTinyInteger('previous_pregnancies_count');
            $table->unsignedTinyInteger('previous_births_count');
            $table->unsignedTinyInteger('living_children_count');
            $table->unsignedTinyInteger('miscarriages_count')->default(0);
            $table->unsignedTinyInteger('stillbirths_count')->default(0);
            $table->unsignedTinyInteger('neonatal_deaths_count')->default(0);
            $table->unsignedTinyInteger('caesarean_count')->default(0);
            $table->unsignedTinyInteger('assisted_deliveries_count')->default(0);
            $table->unsignedTinyInteger('preterm_births_count')->default(0);
            $table->unsignedTinyInteger('low_birth_weight_count')->default(0);
            $table->boolean('had_heavy_bleeding_after_birth')->default(false);
            $table->boolean('had_preeclampsia')->default(false);
            $table->date('last_delivery_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obstetric_histories');
    }
};

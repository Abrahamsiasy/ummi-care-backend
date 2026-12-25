<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_template_id')->constrained()->cascadeOnDelete();
            $table->integer('sequence');
            $table->string('label', 150);
            $table->json('label_translations')->nullable();
            $table->string('event_type');
            $table->string('anchor');
            $table->integer('offset_days');
            $table->integer('offset_months')->default(0);
            $table->integer('window_before_days')->default(0);
            $table->integer('window_after_days')->default(0);
            $table->foreignId('vaccine_id')->nullable()->constrained('vaccines')->restrictOnDelete();
            $table->integer('dose_number')->nullable();
            $table->string('condition')->default('always');
            $table->boolean('send_reminder')->default(true);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['schedule_template_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_template_items');
    }
};

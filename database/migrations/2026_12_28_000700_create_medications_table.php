<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('medication_catalog_id')->nullable()->constrained('medication_catalog')->restrictOnDelete();
            $table->string('name_free_text', 150)->nullable();
            $table->string('reason', 255)->nullable();
            $table->decimal('dose_amount', 8, 2)->nullable();
            $table->string('dose_unit', 20)->nullable();
            $table->string('dose_text', 100)->nullable();
            $table->string('frequency', 30);
            $table->string('route', 20)->default('oral');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('active');
            $table->string('stopped_reason', 255)->nullable();
            $table->string('prescriber_type', 30);
            $table->string('prescriber_name', 150)->nullable();
            $table->boolean('is_restricted')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_type', 'subject_id']);
            $table->index('status');
            $table->index('end_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medications');
    }
};

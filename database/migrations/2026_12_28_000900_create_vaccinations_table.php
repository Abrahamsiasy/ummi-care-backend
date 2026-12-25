<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vaccinations', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('vaccine_id')->constrained('vaccines')->restrictOnDelete();
            $table->unsignedTinyInteger('dose_number');
            $table->date('given_date');
            $table->string('source', 30);
            $table->foreignId('given_at_facility_id')->nullable()->constrained('facilities')->restrictOnDelete();
            $table->foreignId('given_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('batch_number', 50)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vaccinations');
    }
};

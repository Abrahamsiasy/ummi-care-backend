<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complications', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('pregnancy_id')->nullable()->constrained('pregnancies')->restrictOnDelete();
            $table->foreignId('complication_type_id')->constrained('complication_types')->restrictOnDelete();
            $table->string('other_name', 150)->nullable();
            $table->date('detected_date');
            $table->string('severity', 20);
            $table->text('action_taken')->nullable();
            $table->string('status', 20)->default('active');
            $table->date('resolved_date')->nullable();
            $table->text('outcome')->nullable();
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
        Schema::dropIfExists('complications');
    }
};

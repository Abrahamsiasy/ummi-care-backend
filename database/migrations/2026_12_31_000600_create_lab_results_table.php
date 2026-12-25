<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_results', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('visit_id')->nullable()->constrained('visits')->restrictOnDelete();
            $table->foreignId('lab_test_type_id')->constrained('lab_test_types')->restrictOnDelete();
            $table->date('test_date');
            $table->decimal('result_numeric', 8, 2)->nullable();
            $table->text('result_value')->nullable();
            $table->string('performed_at', 30);
            $table->boolean('is_restricted')->default(false);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_type', 'subject_id']);
            $table->index('visit_id');
            $table->index('lab_test_type_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_results');
    }
};

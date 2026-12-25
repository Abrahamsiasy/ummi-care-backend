<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_conditions', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('condition_type_id')->constrained('condition_types')->restrictOnDelete();
            $table->string('other_name', 150)->nullable();
            $table->string('status', 20);
            $table->date('diagnosed_date')->nullable();
            $table->string('source', 30);
            $table->boolean('on_treatment')->nullable();
            $table->boolean('is_restricted')->default(false);
            $table->text('details')->nullable();
            $table->date('resolved_date')->nullable();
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
        Schema::dropIfExists('health_conditions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visit_danger_signs', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('visit_id')->constrained('visits')->restrictOnDelete();
            $table->foreignId('danger_sign_id')->constrained('danger_signs')->restrictOnDelete();
            $table->boolean('present');
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['visit_id', 'danger_sign_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_danger_signs');
    }
};

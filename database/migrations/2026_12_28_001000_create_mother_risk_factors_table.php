<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mother_risk_factors', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('pregnancy_id')->constrained('pregnancies')->restrictOnDelete();
            $table->foreignId('risk_factor_id')->constrained('risk_factors')->restrictOnDelete();
            $table->string('source', 20);
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['pregnancy_id', 'risk_factor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mother_risk_factors');
    }
};

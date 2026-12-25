<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mother_transfers', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('mother_id')->constrained('mothers')->restrictOnDelete();
            $table->foreignId('from_facility_id')->constrained('facilities')->restrictOnDelete();
            $table->foreignId('to_facility_id')->nullable()->constrained('facilities')->restrictOnDelete();
            $table->string('to_outside_name', 150)->nullable();
            $table->foreignId('from_midwife_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('to_midwife_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reason', 255);
            $table->foreignId('transferred_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('transferred_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mother_transfers');
    }
};

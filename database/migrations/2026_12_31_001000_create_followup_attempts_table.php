<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('followup_attempts', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('missed_visit_followup_id')->constrained('missed_visit_followups')->restrictOnDelete();
            $table->dateTime('attempted_at');
            $table->string('method', 30);
            $table->string('outcome', 30);
            $table->foreignId('missed_visit_reason_id')->nullable()->constrained('missed_visit_reasons')->restrictOnDelete();
            $table->date('new_appointment_date')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index('missed_visit_followup_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('followup_attempts');
    }
};

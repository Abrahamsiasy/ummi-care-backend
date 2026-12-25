<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('mother_id')->constrained('mothers')->restrictOnDelete();
            $table->foreignId('baby_id')->nullable()->constrained('babies')->restrictOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained('visits')->restrictOnDelete();
            $table->foreignId('from_facility_id')->nullable()->constrained('facilities')->restrictOnDelete();
            $table->foreignId('to_facility_id')->nullable()->constrained('facilities')->restrictOnDelete();
            $table->string('to_other_text', 150)->nullable();
            $table->foreignId('referral_reason_id')->constrained('referral_reasons')->restrictOnDelete();
            $table->text('reason_details')->nullable();
            $table->string('urgency', 20);
            $table->dateTime('referred_at');
            $table->foreignId('referred_by')->constrained('users')->restrictOnDelete();
            $table->string('transport', 30)->default('none');
            $table->date('follow_up_due_date');
            $table->string('status', 20)->default('referred');
            $table->dateTime('status_updated_at');
            $table->foreignId('status_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('outcome', 30)->nullable();
            $table->text('outcome_notes')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_type', 'subject_id']);
            $table->index('mother_id');
            $table->index('baby_id');
            $table->index('visit_id');
            $table->index('status');
            $table->index('urgency');
            $table->index('follow_up_due_date');
            $table->index('to_facility_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};

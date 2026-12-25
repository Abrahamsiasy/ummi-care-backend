<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('mother_id')->constrained('mothers')->restrictOnDelete();
            $table->string('consent_type', 30);
            $table->foreignId('consent_text_id')->constrained('consent_texts')->restrictOnDelete();
            $table->boolean('granted');
            $table->string('method', 30);
            $table->string('given_by_name', 150)->nullable();
            $table->string('given_by_relationship', 50)->nullable();
            $table->foreignId('witnessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->string('withdrawn_reason', 255)->nullable();
            $table->string('paper_form_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['mother_id', 'consent_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
    }
};

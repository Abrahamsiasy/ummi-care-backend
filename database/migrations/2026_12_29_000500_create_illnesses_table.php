<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('illnesses', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('baby_id')->constrained('babies')->restrictOnDelete();
            $table->foreignId('illness_type_id')->constrained('illness_types')->restrictOnDelete();
            $table->string('other_name', 150)->nullable();
            $table->date('onset_date');
            $table->string('severity', 20);
            $table->text('symptoms')->nullable();
            $table->text('treatment')->nullable();
            $table->string('treated_at', 20);
            $table->string('outcome', 20)->default('ongoing');
            $table->date('resolved_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index('baby_id');
            $table->index('illness_type_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('illnesses');
    }
};

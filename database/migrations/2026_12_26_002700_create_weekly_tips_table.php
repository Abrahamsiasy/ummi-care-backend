<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_tips', function (Blueprint $table) {
            $table->id();
            $table->string('audience');
            $table->integer('week_number');
            $table->string('language_code', 10);
            $table->text('body');
            $table->string('source', 255)->nullable();
            $table->string('status')->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('language_code')->references('code')->on('languages')->restrictOnDelete();
            $table->unique(['audience', 'week_number', 'language_code'], 'weekly_tips_unique_row');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_tips');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('report_key', 40);
            $table->json('filters');
            $table->string('status', 20)->default('queued');
            $table->string('file_path')->nullable();
            $table->unsignedInteger('rows_count')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('status');
            $table->index('expires_at');
            $table->index('report_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_exports');
    }
};

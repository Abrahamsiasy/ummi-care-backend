<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_mutations', function (Blueprint $table) {
            $table->id();
            $table->char('mutation_uuid', 36)->unique();
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('entity', 50);
            $table->string('op', 30);
            $table->char('record_uuid', 36);
            $table->string('status', 30);
            $table->json('result');
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'received_at']);
            $table->index('record_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_mutations');
    }
};

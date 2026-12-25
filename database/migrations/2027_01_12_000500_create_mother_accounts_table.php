<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mother_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mother_id')->unique()->constrained('mothers')->restrictOnDelete();
            $table->string('pin_hash');
            $table->string('status', 20)->default('active');
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mother_accounts');
    }
};

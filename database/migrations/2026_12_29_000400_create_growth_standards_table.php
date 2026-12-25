<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('growth_standards', function (Blueprint $table) {
            $table->id();
            $table->string('indicator', 30);
            $table->string('sex', 10);
            $table->unsignedSmallInteger('age_days')->nullable();
            $table->decimal('length_cm', 5, 1)->nullable();
            $table->decimal('l', 8, 4);
            $table->decimal('m', 8, 4);
            $table->decimal('s', 8, 5);
            $table->timestamps();

            $table->index(['indicator', 'sex', 'age_days']);
            $table->index(['indicator', 'sex', 'length_cm']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('growth_standards');
    }
};

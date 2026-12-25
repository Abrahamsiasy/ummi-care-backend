<?php

use App\Support\LookupSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vaccines', function (Blueprint $table) {
            LookupSchema::common($table, true);
            $table->string('applies_to');
            $table->integer('total_doses');
            $table->integer('first_dose_number')->default(1);
            $table->string('route')->nullable();
            $table->integer('catch_up_max_age_months')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vaccines');
    }
};

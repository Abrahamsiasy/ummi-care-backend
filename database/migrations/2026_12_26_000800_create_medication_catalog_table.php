<?php

use App\Support\LookupSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_catalog', function (Blueprint $table) {
            LookupSchema::common($table, true);
            $table->string('generic_name')->nullable();
            $table->string('form');
            $table->string('category');
            $table->string('default_dose_text')->nullable();
            $table->boolean('is_sensitive')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_catalog');
    }
};

<?php

use App\Support\LookupSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_test_types', function (Blueprint $table) {
            LookupSchema::common($table, true);
            $table->string('result_type');
            $table->string('unit')->nullable();
            $table->json('options')->nullable();
            $table->boolean('is_sensitive')->default(false);
            $table->string('applies_to');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_test_types');
    }
};

<?php

use App\Support\LookupSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allergy_types', function (Blueprint $table) {
            LookupSchema::common($table, true);
            $table->string('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allergy_types');
    }
};

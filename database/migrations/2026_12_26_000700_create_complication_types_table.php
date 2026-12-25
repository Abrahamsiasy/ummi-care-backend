<?php

use App\Support\LookupSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complication_types', function (Blueprint $table) {
            LookupSchema::common($table, true);
            $table->string('applies_to');
            $table->string('default_severity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complication_types');
    }
};

<?php

use App\Support\LookupSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_types', function (Blueprint $table) {
            LookupSchema::common($table, false);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_types');
    }
};

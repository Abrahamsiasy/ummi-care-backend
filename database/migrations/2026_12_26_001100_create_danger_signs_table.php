<?php

use App\Support\LookupSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('danger_signs', function (Blueprint $table) {
            LookupSchema::common($table, true);
            $table->string('applies_to');
            $table->boolean('suggests_referral')->default(false);
            $table->string('urgency');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('danger_signs');
    }
};

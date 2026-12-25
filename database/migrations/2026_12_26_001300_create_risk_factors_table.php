<?php

use App\Support\LookupSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_factors', function (Blueprint $table) {
            LookupSchema::common($table, true);
            $table->string('rule_key')->nullable();
            $table->json('rule_params')->nullable();
            $table->boolean('makes_high_risk')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_factors');
    }
};

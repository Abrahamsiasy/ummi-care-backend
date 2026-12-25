<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_organization_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['partner_organization_id', 'area_id'], 'partner_area_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_organization_areas');
    }
};

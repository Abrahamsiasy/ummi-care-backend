<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anc_fetal_observations', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('anc_detail_id')->constrained('anc_details')->restrictOnDelete();
            $table->unsignedTinyInteger('fetus_number');
            $table->smallInteger('heart_rate_bpm')->nullable();
            $table->string('presentation', 20)->nullable();
            $table->boolean('movement_felt')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['anc_detail_id', 'fetus_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anc_fetal_observations');
    }
};

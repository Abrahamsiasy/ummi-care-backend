<?php

use App\Support\LookupSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_document_types', function (Blueprint $table) {
            LookupSchema::common($table, false);
            $table->boolean('requires_number')->default(false);
            $table->boolean('requires_issuer')->default(false);
            $table->boolean('requires_issue_date')->default(false);
            $table->boolean('requires_expiry_date')->default(false);
            $table->json('required_for_cadres')->nullable();
            $table->boolean('is_sensitive_number')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_document_types');
    }
};

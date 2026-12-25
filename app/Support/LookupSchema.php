<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;

class LookupSchema
{
    public static function common(Blueprint $table, bool $clinical = true): void
    {
        $table->id();
        $table->string('code', 50)->unique();
        $table->string('name', 150);
        $table->json('name_translations')->nullable();
        $table->text('description')->nullable();
        $table->boolean('is_active')->default(true);
        $table->boolean('is_draft')->default($clinical);
        $table->integer('sort_order')->default(0);
        $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamp('approved_at')->nullable();
        $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamps();

        $table->index('is_active');
        $table->index('is_draft');
    }
}

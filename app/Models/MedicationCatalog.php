<?php

namespace App\Models;

use App\Enums\MedicationCategory;
use App\Enums\MedicationForm;
use Database\Factories\MedicationCatalogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MedicationCatalog extends Lookup
{
    /** @use HasFactory<MedicationCatalogFactory> */
    use HasFactory;

    protected $table = 'medication_catalog';

    public static function isClinical(): bool
    {
        return true;
    }

    protected function extraCasts(): array
    {
        return [
            'form' => MedicationForm::class,
            'category' => MedicationCategory::class,
            'is_sensitive' => 'boolean',
        ];
    }
}

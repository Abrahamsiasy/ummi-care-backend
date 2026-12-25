<?php

namespace App\Models;

use Database\Factories\StaffDocumentTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StaffDocumentType extends Lookup
{
    /** @use HasFactory<StaffDocumentTypeFactory> */
    use HasFactory;

    protected $table = 'staff_document_types';

    public static function isClinical(): bool
    {
        return false;
    }

    protected function extraCasts(): array
    {
        return [
            'requires_number' => 'boolean',
            'requires_issuer' => 'boolean',
            'requires_issue_date' => 'boolean',
            'requires_expiry_date' => 'boolean',
            'required_for_cadres' => 'array',
            'is_sensitive_number' => 'boolean',
        ];
    }
}

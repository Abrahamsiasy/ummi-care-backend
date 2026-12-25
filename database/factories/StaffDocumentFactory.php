<?php

namespace Database\Factories;

use App\Enums\DocumentVerificationStatus;
use App\Models\StaffDocument;
use App\Models\StaffDocumentType;
use App\Models\StaffProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffDocument>
 */
class StaffDocumentFactory extends Factory
{
    protected $model = StaffDocument::class;

    public function definition(): array
    {
        return [
            'staff_profile_id' => StaffProfile::factory(),
            'staff_document_type_id' => StaffDocumentType::factory(),
            'issuing_country' => 'SS',
            'file_path' => 'staff-documents/sample.pdf',
            'file_original_name' => 'sample.pdf',
            'file_mime' => 'application/pdf',
            'file_size_bytes' => 1024,
            'verification_status' => DocumentVerificationStatus::Pending,
        ];
    }
}

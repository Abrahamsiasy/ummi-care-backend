<?php

namespace Database\Factories;

use App\Enums\ReportExportStatus;
use App\Enums\ReportKey;
use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportExport>
 */
class ReportExportFactory extends Factory
{
    protected $model = ReportExport::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'report_key' => ReportKey::FollowUp,
            'filters' => ['format' => 'csv'],
            'status' => ReportExportStatus::Queued,
        ];
    }
}

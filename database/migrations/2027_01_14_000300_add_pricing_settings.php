<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach ($this->rows() as $key => $row) {
            if (DB::table('system_settings')->where('key', $key)->exists()) {
                continue;
            }

            DB::table('system_settings')->insert([
                'key' => $key,
                'value' => json_encode($row['value']),
                'type' => 'string',
                'group' => 'pricing',
                'description' => $row['description'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('system_settings')->where('group', 'pricing')->delete();
    }

    /**
     * @return array<string, array{value: string, description: string}>
     */
    private function rows(): array
    {
        return [
            'pricing.currency' => ['value' => '', 'description' => 'Currency for organisation prices. Empty until decided.'],
            'pricing.per_clinic_month' => ['value' => '', 'description' => 'Price per clinic per month. Empty until decided.'],
            'pricing.per_mother_month' => ['value' => '', 'description' => 'Price per active mother per month. Empty until decided.'],
            'pricing.setup_fee' => ['value' => '', 'description' => 'One-time setup and training fee per new clinic. Empty until decided.'],
            'pricing.sms_per_message' => ['value' => '', 'description' => 'SMS price per message. Empty until decided.'],
        ];
    }
};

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
                'type' => $row['type'],
                'group' => 'website',
                'description' => $row['description'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('system_settings')->where('group', 'website')->delete();
    }

    /**
     * @return array<string, array{value: string, type: string, description: string}>
     */
    private function rows(): array
    {
        return [
            'website.contact_email' => ['value' => '', 'type' => 'string', 'description' => 'Public contact email shown on the website.'],
            'website.contact_phone' => ['value' => '', 'type' => 'string', 'description' => 'Public contact phone shown on the website.'],
            'website.address' => ['value' => '', 'type' => 'string', 'description' => 'Public street address or office location.'],
            'website.city' => ['value' => '', 'type' => 'string', 'description' => 'Public city or area.'],
            'website.country' => ['value' => 'South Sudan', 'type' => 'string', 'description' => 'Public country.'],
            'website.organisation' => ['value' => '', 'type' => 'string', 'description' => 'Organisation name shown on the website, if confirmed.'],
            'website.terms' => ['value' => '', 'type' => 'string', 'description' => 'Website terms and conditions. Empty uses the default text.'],
            'website.privacy' => ['value' => '', 'type' => 'string', 'description' => 'Website privacy notice. Empty uses the default text.'],
        ];
    }
};

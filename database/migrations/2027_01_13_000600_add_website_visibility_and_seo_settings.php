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
        DB::table('system_settings')->whereIn('key', array_keys($this->rows()))->delete();
    }

    /**
     * @return array<string, array{value: mixed, type: string, description: string}>
     */
    private function rows(): array
    {
        return [
            'website.show_members_on_home' => ['value' => true, 'type' => 'bool', 'description' => 'Show published members on the public home page.'],
            'website.show_members_in_nav' => ['value' => false, 'type' => 'bool', 'description' => 'Show the Team link in the public website navigation.'],
            'website.seo_title' => ['value' => '', 'type' => 'string', 'description' => 'Home page title for search and AI indexes. Empty uses the default.'],
            'website.seo_description' => ['value' => '', 'type' => 'string', 'description' => 'Home page description for search and AI indexes. Empty uses the default.'],
        ];
    }
};

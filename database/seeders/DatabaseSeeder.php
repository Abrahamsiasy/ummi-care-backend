<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            LanguageSeeder::class,
            SystemSettingSeeder::class,
            LookupSeeder::class,
            ScheduleTemplateSeeder::class,
            ConsentTextSeeder::class,
            MessageTemplateSeeder::class,
            WeeklyTipSeeder::class,
            SuperAdminSeeder::class,
            GrowthStandardSeeder::class,
        ]);
    }
}

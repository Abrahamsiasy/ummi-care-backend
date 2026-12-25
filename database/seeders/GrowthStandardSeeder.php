<?php

namespace Database\Seeders;

use App\Enums\BabySex;
use App\Enums\GrowthIndicator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GrowthStandardSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('growth_standards')->exists()) {
            return;
        }

        $now = now();
        $rows = [];

        $rows = array_merge($rows, $this->ageRows('weianthro.txt', GrowthIndicator::WeightForAge, $now));
        $rows = array_merge($rows, $this->ageRows('lenanthro.txt', GrowthIndicator::LengthForAge, $now));
        $rows = array_merge($rows, $this->lengthRows('wflanthro.txt', GrowthIndicator::WeightForLength, $now));
        $rows = array_merge($rows, $this->lengthRows('wfhanthro.txt', GrowthIndicator::WeightForHeight, $now));

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('growth_standards')->insert($chunk);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function ageRows(string $file, GrowthIndicator $indicator, mixed $now): array
    {
        $rows = [];
        foreach ($this->lines($file) as $parts) {
            $rows[] = [
                'indicator' => $indicator->value,
                'sex' => $this->sex($parts[0])->value,
                'age_days' => (int) $parts[1],
                'length_cm' => null,
                'l' => $parts[2],
                'm' => $parts[3],
                's' => $parts[4],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lengthRows(string $file, GrowthIndicator $indicator, mixed $now): array
    {
        $rows = [];
        foreach ($this->lines($file) as $parts) {
            $rows[] = [
                'indicator' => $indicator->value,
                'sex' => $this->sex($parts[0])->value,
                'age_days' => null,
                'length_cm' => $parts[1],
                'l' => $parts[2],
                'm' => $parts[3],
                's' => $parts[4],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private function lines(string $file): array
    {
        $path = database_path('data/who/'.$file);
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        fgetcsv($handle, 0, "\t");
        $rows = [];
        while (($parts = fgetcsv($handle, 0, "\t")) !== false) {
            if (count($parts) >= 5) {
                $rows[] = $parts;
            }
        }
        fclose($handle);

        return $rows;
    }

    private function sex(string $code): BabySex
    {
        return $code === '1' ? BabySex::Male : BabySex::Female;
    }
}

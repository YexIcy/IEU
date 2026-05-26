<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class AcademicPeriodsSeeder extends Seeder
{
    public function run(): void
    {
        $startDate = CarbonImmutable::today();

        foreach (range(1, 9) as $quarter) {
            $periodStartDate = $startDate->addDays(($quarter - 1) * 30);
            $periodEndDate = $periodStartDate->addDays(29);

            AcademicPeriod::query()->updateOrCreate(
                ['code' => str_pad((string) $quarter, 2, '0', STR_PAD_LEFT)],
                [
                    'name' => $this->quarterName($quarter),
                    'start_date' => $periodStartDate,
                    'end_date' => $periodEndDate,
                    'is_active' => true,
                ],
            );
        }
    }

    protected function quarterName(int $quarter): string
    {
        return match ($quarter) {
            1 => 'Primer Cuatrimestre',
            2 => 'Segundo Cuatrimestre',
            3 => 'Tercer Cuatrimestre',
            4 => 'Cuarto Cuatrimestre',
            5 => 'Quinto Cuatrimestre',
            6 => 'Sexto Cuatrimestre',
            7 => 'Septimo Cuatrimestre',
            8 => 'Octavo Cuatrimestre',
            9 => 'Noveno Cuatrimestre',
        };
    }
}

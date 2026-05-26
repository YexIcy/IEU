<?php

namespace Database\Seeders\Support;

use App\Models\AcademicPeriod;
use App\Models\Program;
use App\Models\ProgramSubject;
use App\Models\Subject;

trait SeedsProgramCurriculum
{
    protected function seedProgramCurriculum(
        string $programCode,
        string $programName,
        array $subjectsByQuarter,
        ?string $level = 'licenciatura',
        ?string $modality = 'escolar',
    ): void {
        $program = Program::query()->updateOrCreate(
            ['code' => $programCode],
            [
                'name' => $programName,
                'level' => $level,
                'modality' => $modality,
                'is_active' => true,
            ],
        );

        foreach ($subjectsByQuarter as $quarter => $subjects) {
            $subjectIds = [];

            foreach (array_values($subjects) as $index => $subject) {
                $record = Subject::query()->firstOrCreate(
                    ['code' => $subject['code']],
                    [
                        'name' => $subject['name'],
                        'credits' => 20,
                        'blackboard_code' => $subject['blackboard_code'] ?? null,
                        'is_active' => true,
                    ],
                );

                $record->fill([
                    'credits' => $record->credits ?? 20,
                    'blackboard_code' => $record->blackboard_code ?? ($subject['blackboard_code'] ?? null),
                    'is_active' => true,
                ]);

                if ($record->isDirty()) {
                    $record->save();
                }

                ProgramSubject::query()->updateOrCreate(
                    [
                        'program_id' => $program->id,
                        'subject_id' => $record->id,
                    ],
                    [
                        'quarter_number' => $quarter,
                        'is_required' => ! str_contains(mb_strtolower($subject['name']), 'optativa'),
                        'sort_order' => $index + 1,
                    ],
                );

                $subjectIds[] = $record->id;
            }

            $academicPeriod = AcademicPeriod::query()
                ->where('code', str_pad((string) $quarter, 2, '0', STR_PAD_LEFT))
                ->first();

            if ($academicPeriod) {
                $academicPeriod->subjects()->syncWithoutDetaching($subjectIds);
            }
        }
    }
}

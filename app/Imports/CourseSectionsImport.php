<?php

namespace App\Imports;

use App\Models\AcademicPeriod;
use App\Models\CourseSection;
use App\Models\Group;
use App\Models\Program;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class CourseSectionsImport implements ToCollection, WithHeadingRow, WithValidation
{
    public function collection(Collection $rows)
    {
        $academicPeriod = AcademicPeriod::firstOrCreate(
            ['code' => date('Y').'-C1'],
            [
                'name' => 'Ciclo 1 '.date('Y'),
                'start_date' => now()->startOfYear(),
                'end_date' => now()->endOfYear(),
                'is_active' => true,
            ]
        );

        $program = Program::firstOrCreate(
            ['code' => 'DEFAULT'],
            ['name' => 'Programa General', 'is_active' => true]
        );

        foreach ($rows as $row) {
            $subject = Subject::firstOrCreate(
                ['code' => $row['subject_code']],
                ['name' => $row['subject_name'] ?? $row['subject_code'], 'is_active' => true]
            );

            $group = Group::firstOrCreate(
                [
                    'code' => $row['group_code'],
                    'academic_period_id' => $academicPeriod->id,
                    'program_id' => $program->id,
                ],
                [
                    'name' => $row['group_name'] ?? $row['group_code'],
                    'is_active' => true,
                ]
            );

            $teacher = null;
            if (! empty($row['teacher_email'])) {
                $teacher = User::where('email', $row['teacher_email'])->first();
            }

            CourseSection::updateOrCreate(
                [
                    'group_id' => $group->id,
                    'subject_id' => $subject->id,
                ],
                [
                    'code' => $row['course_id'],
                    'teacher_id' => $teacher?->id,
                    'starts_at' => $academicPeriod->start_date,
                    'ends_at' => $academicPeriod->end_date,
                    'status' => 'active',
                ]
            );
        }
    }

    public function rules(): array
    {
        return [
            'course_id' => 'required|string|max:255',
            'subject_code' => 'required|string|max:255',
            'group_code' => 'required|string|max:255',
            'subject_name' => 'nullable|string|max:255',
            'group_name' => 'nullable|string|max:255',
            'teacher_email' => 'nullable|email|max:255',
        ];
    }
}

<?php

namespace App\Imports;

use App\Models\AcademicPeriod;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\GradeEntry;
use App\Models\GradingComponent;
use App\Models\GradingPeriod;
use App\Models\Group;
use App\Models\Program;
use App\Models\Student;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;

class BlackboardImport implements ToCollection, WithStartRow
{
    protected ?int $academicPeriodId = null;

    protected ?int $subjectId = null;

    protected ?int $groupId = null;

    protected ?int $courseSectionId = null;

    protected ?int $gradingPeriodId = null;

    protected array $gradeComponentIds = [];

    public function startRow(): int
    {
        return 1;
    }

    public function collection(Collection $rows)
    {
        if ($rows->isEmpty()) {
            return;
        }

        $headers = $rows->first()->toArray();
        $gradeColumns = $this->extractGradeColumns($headers);

        $this->processCourseMetadata($headers, $rows);

        foreach ($rows->skip(1) as $row) {
            $this->processStudent($row, $gradeColumns);
        }
    }

    protected function extractGradeColumns(array $headers): array
    {
        $gradeColumns = [];
        foreach ($headers as $index => $header) {
            if (preg_match('/(.+?)\s*\[Puntos totales:\s*(\d+(?:\.\d+)?)\s*.*?\]\s*\|(\d+)/', $header, $matches)) {
                $gradeColumns[] = [
                    'index' => $index,
                    'name' => trim($matches[1]),
                    'max_score' => (float) $matches[2],
                    'blackboard_id' => $matches[3],
                ];
            }
        }

        return $gradeColumns;
    }

    protected function processCourseMetadata(array $headers, Collection $rows)
    {
        $filename = basename(request()->file('file')?->getClientOriginalName() ?? 'course.csv', '.csv');

        if (preg_match('/gc_([A-Z0-9._-]+)_(\d{4})_C(\d+)\.([A-Z]+)/', $filename, $matches)) {
            $courseCode = $matches[1];
            $year = $matches[2];
            $cycle = $matches[3];
            $periodName = $matches[4];
        } else {
            $courseCode = $filename;
            $year = date('Y');
            $cycle = 1;
            $periodName = 'ORD';
        }

        $subjectCode = preg_replace('/[^A-Z0-9]/i', '', substr($courseCode, -7, 6)) ?: 'SUB';
        $subjectName = $courseCode;

        $academicPeriod = AcademicPeriod::firstOrCreate(
            ['code' => "{$year}-C{$cycle}"],
            [
                'name' => "Ciclo {$cycle} {$year}",
                'start_date' => Carbon::createFromFormat('Y', $year)->startOfYear(),
                'end_date' => Carbon::createFromFormat('Y', $year)->endOfYear(),
                'is_active' => true,
            ]
        );
        $this->academicPeriodId = $academicPeriod->id;

        $subject = Subject::firstOrCreate(
            ['code' => $subjectCode],
            [
                'name' => $subjectName,
                'is_active' => true,
            ]
        );
        $this->subjectId = $subject->id;

        $program = Program::firstOrCreate(
            ['code' => 'DEFAULT'],
            [
                'name' => 'Programa General',
                'level' => 'general',
                'modality' => 'escolar',
                'is_active' => true,
            ]
        );

        $group = Group::firstOrCreate(
            [
                'academic_period_id' => $academicPeriod->id,
                'program_id' => $program->id,
                'code' => "{$year}-C{$cycle}",
            ],
            [
                'name' => "Grupo {$cycle} {$year}",
                'is_active' => true,
            ]
        );
        $this->groupId = $group->id;

        $courseSection = CourseSection::firstOrCreate(
            ['code' => $courseCode],
            [
                'subject_id' => $subject->id,
                'group_id' => $group->id,
                'teacher_id' => null,
                'starts_at' => $academicPeriod->start_date,
                'ends_at' => $academicPeriod->end_date,
                'status' => 'active',
            ]
        );
        $this->courseSectionId = $courseSection->id;

        $gradingPeriod = GradingPeriod::firstOrCreate(
            [
                'course_section_id' => $courseSection->id,
                'slug' => 'imported-blackboard',
            ],
            [
                'name' => 'Importado Blackboard',
                'sequence' => 1,
                'weight_percentage' => 100,
                'starts_at' => $academicPeriod->start_date,
                'ends_at' => $academicPeriod->end_date,
                'is_active' => true,
            ]
        );
        $this->gradingPeriodId = $gradingPeriod->id;

        $firstRow = $rows->skip(1)->first();
        if ($firstRow) {
            $this->createGradeComponents($firstRow->toArray());
        }
    }

    protected function createGradeComponents(array $firstRowData)
    {
        $headers = array_keys($firstRowData);

        foreach ($headers as $index => $header) {
            if (preg_match('/(.+?)\s*\[Puntos totales:\s*(\d+(?:\.\d+)?)\s*.*?\]\s*\|(\d+)/', $header, $matches)) {
                $name = trim($matches[1]);
                $maxScore = (float) $matches[2];
                $blackboardId = $matches[3];

                $component = GradingComponent::firstOrCreate(
                    [
                        'grading_period_id' => $this->gradingPeriodId,
                        'code' => 'COMP-'.$blackboardId,
                    ],
                    [
                        'name' => $name,
                        'weight_percentage' => 0,
                        'max_points' => $maxScore,
                        'passing_score' => null,
                        'sort_order' => $index + 1,
                    ]
                );

                $this->gradeComponentIds[$blackboardId] = $component->id;
            }
        }
    }

    protected function processStudent($row, array $gradeColumns)
    {
        $rowArray = $row->toArray();

        $studentId = $rowArray['ID de estudiante'] ?? null;
        if (! $studentId) {
            return;
        }

        $lastName = $rowArray['Apellidos'] ?? '';
        $firstName = $rowArray['Nombre'] ?? '';
        $email = $rowArray['Nombre de usuario'] ?? null;
        $availability = $rowArray['Disponibilidad'] ?? 'Sí';

        $student = Student::firstOrCreate(
            ['matricula' => $studentId],
            [
                'full_name' => trim($firstName.' '.$lastName),
                'institutional_email' => $email,
                'blackboard_username' => $email,
                'notification_channel' => 'email',
                'is_active' => $availability === 'Sí',
            ]
        );

        $enrollment = Enrollment::firstOrCreate(
            [
                'student_id' => $student->id,
                'course_section_id' => $this->courseSectionId,
            ],
            [
                'status' => 'active',
                'enrollment_source' => 'blackboard_import',
                'enrolled_at' => now(),
            ]
        );

        foreach ($gradeColumns as $gradeColumn) {
            $index = $gradeColumn['index'];
            $blackboardId = $gradeColumn['blackboard_id'];
            $score = isset($rowArray[$index]) ? (float) str_replace(',', '.', $rowArray[$index]) : null;

            if (isset($this->gradeComponentIds[$blackboardId])) {
                GradeEntry::updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'grading_component_id' => $this->gradeComponentIds[$blackboardId],
                    ],
                    [
                        'score' => $score,
                        'was_submitted' => true,
                        'submitted_at' => now(),
                    ]
                );
            }
        }
    }

    public function getCourseSectionId(): ?int
    {
        return $this->courseSectionId;
    }

    public function getSubjectId(): ?int
    {
        return $this->subjectId;
    }

    public function getGroupId(): ?int
    {
        return $this->groupId;
    }

    public function getAcademicPeriodId(): ?int
    {
        return $this->academicPeriodId;
    }
}

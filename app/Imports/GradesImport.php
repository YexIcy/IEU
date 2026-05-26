<?php

namespace App\Imports;

use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\GradeEntry;
use App\Models\GradingComponent;
use App\Models\GradingPeriod;
use App\Models\GroupMembership;
use App\Models\Student;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class GradesImport implements ToCollection, WithHeadingRow
{
    public function __construct(
        protected int $courseSectionId,
        protected int $batchSize = 100
    ) {}

    public function collection(Collection $rows)
    {
        $courseSection = CourseSection::with(['group'])->find($this->courseSectionId);

        if (! $courseSection) {
            return;
        }

        $groupId = $courseSection->group_id;
        $gradingPeriodData = $this->resolveGradingPeriodData($rows);

        $gradingPeriod = GradingPeriod::updateOrCreate(
            [
                'course_section_id' => $courseSection->id,
                'slug' => $gradingPeriodData['slug'],
            ],
            [
                'name' => $gradingPeriodData['name'],
                'sequence' => $gradingPeriodData['sequence'],
                'weight_percentage' => $gradingPeriodData['weight_percentage'],
                'starts_at' => $courseSection->starts_at,
                'ends_at' => $courseSection->ends_at,
                'is_active' => true,
            ]
        );

        $studentIds = [];
        $studentData = [];
        $enrollmentData = [];
        $gradeComponentData = [];
        $gradeEntryData = [];

        $rows->each(function ($row) use (&$studentIds, &$studentData, &$enrollmentData, &$gradeComponentData, &$gradeEntryData) {
            $rowArray = $row->toArray();
            $normalizedStudent = $this->normalizeStudentRow($rowArray);
            $studentId = $normalizedStudent['student_id'];
            $username = $normalizedStudent['username'];

            if (! $studentId && ! $username) {
                return;
            }

            $existingStudent = Student::where('matricula', $studentId)
                ->orWhere('blackboard_username', $username)
                ->first();

            if ($existingStudent) {
                $studentIds[] = $existingStudent->id;
                $studentData[] = [
                    'id' => $existingStudent->id,
                    'full_name' => $normalizedStudent['full_name'] ?: $existingStudent->full_name,
                    'institutional_email' => $normalizedStudent['institutional_email'] ?: $existingStudent->institutional_email,
                ];
            } elseif ($studentId) {
                $studentData[] = [
                    'matricula' => $studentId,
                    'full_name' => $normalizedStudent['full_name'] ?: $studentId,
                    'institutional_email' => $normalizedStudent['institutional_email'],
                    'blackboard_username' => $normalizedStudent['username'],
                    'notification_channel' => 'email',
                    'is_active' => true,
                ];
            } else {
                return;
            }
        });

        if (empty($studentData)) {
            return;
        }

        Student::upsert(
            array_filter($studentData, fn ($s) => isset($s['matricula'])),
            ['matricula'],
            ['full_name', 'institutional_email', 'blackboard_username', 'is_active']
        );

        $studentIds = [];
        foreach ($studentData as $student) {
            if (isset($student['matricula'])) {
                $s = Student::where('matricula', $student['matricula'])->first();
                if ($s) {
                    $studentIds[] = $s->id;
                }
            } else {
                $studentIds[] = $student['id'];
            }
        }

        $groupMembershipData = array_map(fn ($sid) => [
            'group_id' => $groupId,
            'student_id' => $sid,
            'joined_at' => now()->toDateString(),
            'status' => 'active',
        ], $studentIds);

        if (! empty($groupMembershipData)) {
            GroupMembership::upsert(
                array_map(fn ($m) => [
                    'group_id' => $m['group_id'],
                    'student_id' => $m['student_id'],
                    'joined_at' => $m['joined_at'],
                    'status' => $m['status'],
                ], $groupMembershipData),
                ['group_id', 'student_id'],
                ['joined_at', 'status']
            );
        }

        $memberships = GroupMembership::where('group_id', $groupId)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        $enrollmentData = [];
        foreach ($studentIds as $sid) {
            $enrollmentData[] = [
                'student_id' => $sid,
                'course_section_id' => $courseSection->id,
                'group_membership_id' => $memberships->get($sid)?->id,
                'status' => 'active',
                'enrollment_source' => 'import',
                'enrolled_at' => now()->toDateString(),
            ];
        }

        if (! empty($enrollmentData)) {
            Enrollment::upsert(
                array_map(fn ($e) => [
                    'student_id' => $e['student_id'],
                    'course_section_id' => $e['course_section_id'],
                    'group_membership_id' => $e['group_membership_id'],
                    'status' => $e['status'],
                    'enrollment_source' => $e['enrollment_source'],
                    'enrolled_at' => $e['enrolled_at'],
                ], $enrollmentData),
                ['student_id', 'course_section_id'],
                ['group_membership_id', 'status', 'enrollment_source', 'enrolled_at']
            );
        }

        $enrollments = Enrollment::where('course_section_id', $courseSection->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        $rows->each(function ($row) use ($gradingPeriod, $enrollments, &$gradeComponentData, &$gradeEntryData) {
            $rowArray = $row->toArray();
            $normalizedStudent = $this->normalizeStudentRow($rowArray);
            $studentId = $normalizedStudent['student_id'];
            $username = $normalizedStudent['username'];

            $student = Student::where('matricula', $studentId)
                ->orWhere('blackboard_username', $username)
                ->first();

            if (! $student) {
                return;
            }

            $enrollment = $enrollments->get($student->id);
            if (! $enrollment) {
                return;
            }

            $gradeColumns = $this->prepareGradeColumns($rowArray);
            $totalMaxPoints = collect($gradeColumns)->sum(fn ($col) => max((float) ($col['max_points'] ?? 0), 0));
            $componentsCount = count($gradeColumns);

            foreach ($gradeColumns as $index => $gradeColumn) {
                $code = $gradeColumn['code'];
                $existingComponent = GradingComponent::where('grading_period_id', $gradingPeriod->id)
                    ->where('code', $code)
                    ->first();

                if ($existingComponent) {
                    $componentId = $existingComponent->id;
                    $existingComponent->update([
                        'name' => $gradeColumn['name'],
                        'weight_percentage' => $this->resolveWeightPercentage(
                            (float) ($gradeColumn['max_points'] ?? 0),
                            $totalMaxPoints,
                            $componentsCount
                        ),
                        'max_points' => $gradeColumn['max_points'],
                        'sort_order' => $index + 1,
                    ]);
                } else {
                    $componentId = GradingComponent::insertGetId([
                        'grading_period_id' => $gradingPeriod->id,
                        'name' => $gradeColumn['name'],
                        'code' => $code,
                        'weight_percentage' => $this->resolveWeightPercentage(
                            (float) ($gradeColumn['max_points'] ?? 0),
                            $totalMaxPoints,
                            $componentsCount
                        ),
                        'max_points' => $gradeColumn['max_points'],
                        'sort_order' => $index + 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($gradeColumn['score'] !== null) {
                    $gradeEntryData[] = [
                        'enrollment_id' => $enrollment->id,
                        'grading_component_id' => $componentId,
                        'score' => $gradeColumn['score'],
                        'was_submitted' => true,
                        'submitted_at' => now()->toDateTimeString(),
                    ];
                }
            }
        });

        if (! empty($gradeEntryData)) {
            foreach (array_chunk($gradeEntryData, $this->batchSize) as $batch) {
                GradeEntry::upsert(
                    array_map(fn ($g) => [
                        'enrollment_id' => $g['enrollment_id'],
                        'grading_component_id' => $g['grading_component_id'],
                        'score' => $g['score'],
                        'was_submitted' => $g['was_submitted'],
                        'submitted_at' => $g['submitted_at'],
                    ], $batch),
                    ['enrollment_id', 'grading_component_id'],
                    ['score', 'was_submitted', 'submitted_at']
                );
            }
        }
    }

    protected function normalizeStudentRow(array $row): array
    {
        $studentId = $row['student_id'] ?? $row['id_de_estudiante'] ?? $row['id_estudiante'] ?? $row['matricula'] ?? null;
        $firstName = trim((string) ($row['first_name'] ?? $row['nombre'] ?? ''));
        $lastName = trim((string) ($row['last_name'] ?? $row['apellidos'] ?? ''));
        $username = $row['nombre_de_usuario'] ?? $row['usuario'] ?? $row['email'] ?? null;
        $institutionalEmail = filled($username) && str_contains((string) $username, '@') ? $username : ($row['email'] ?? null);

        return [
            'student_id' => $studentId ? trim((string) $studentId) : null,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'full_name' => trim($firstName.' '.$lastName),
            'username' => $username ? trim((string) $username) : null,
            'institutional_email' => $institutionalEmail ? trim((string) $institutionalEmail) : null,
        ];
    }

    protected function prepareGradeColumns(array $row): array
    {
        $ignoreKeys = [
            'apellidos', 'nombre', 'nombre_de_usuario', 'usuario',
            'id_de_estudiante', 'student_id', 'id_estudiante', 'ultimo_acceso',
            'disponibilidad', 'matricula', 'full_name', 'institutional_email',
            'personal_email', 'phone', 'notification_channel', 'notification_target',
        ];

        $columns = collect(Arr::except($row, $ignoreKeys))
            ->map(function (mixed $value, string $column): ?array {
                $score = $this->castScore($value);
                if ($score === null) {
                    return null;
                }

                $componentName = $this->normalizeComponentName($column);

                return [
                    'column' => $column,
                    'name' => $componentName,
                    'code' => Str::slug($componentName, '-'),
                    'score' => $score,
                    'max_points' => $this->extractMaxPoints($column),
                    'is_summary' => $this->looksLikeSummaryColumn($componentName),
                ];
            })
            ->filter()
            ->values();

        $detailedColumns = $columns->reject(fn (array $col) => $col['is_summary']);

        if ($detailedColumns->isNotEmpty()) {
            return $detailedColumns->values()->all();
        }

        return $columns->all();
    }

    protected function resolveGradingPeriodData(Collection $rows): array
    {
        $headerRow = $rows->first()?->toArray() ?? [];
        $columns = array_keys(Arr::except($headerRow, [
            'apellidos', 'nombre', 'nombre_de_usuario', 'usuario',
            'id_de_estudiante', 'student_id', 'id_estudiante', 'ultimo_acceso',
            'disponibilidad', 'matricula', 'full_name', 'institutional_email',
            'personal_email', 'phone', 'notification_channel', 'notification_target',
        ]));

        $sequence = collect($columns)
            ->map(fn (string $column): ?int => $this->detectPartialSequence($column))
            ->filter()
            ->values()
            ->first();

        if (! $sequence) {
            return [
                'slug' => 'imported-blackboard',
                'name' => 'Importado Blackboard',
                'sequence' => 1,
                'weight_percentage' => 100,
            ];
        }

        return [
            'slug' => 'blackboard-partial-'.$sequence,
            'name' => match ($sequence) {
                1 => 'Primer parcial',
                2 => 'Segundo parcial',
                3 => 'Tercer parcial',
                default => 'Parcial '.$sequence,
            },
            'sequence' => $sequence,
            'weight_percentage' => in_array($sequence, [1, 2, 3], true) ? 33.33 : 100,
        ];
    }

    protected function normalizeComponentName(string $column): string
    {
        $column = preg_replace('/(?:\||_)\d+$/', '', $column);
        $column = preg_replace('/_?puntos_totales.*$/', '', $column);
        $column = preg_replace('/_{2,}/', '_', $column);
        $column = trim($column, '_');

        return Str::title(str_replace(['_', '-'], ' ', $column));
    }

    protected function detectPartialSequence(string $column): ?int
    {
        $normalized = Str::of($column)
            ->lower()
            ->ascii()
            ->replace('|', ' ')
            ->replace(['-', '_'], ' ')
            ->squish()
            ->value();

        if (preg_match('/\bp\s*([1-9])\b/', $normalized, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/\b([1-9])(er|ro|do)?\s+parcial\b/', $normalized, $matches)) {
            return (int) $matches[1];
        }

        return match (true) {
            str_contains($normalized, 'primer parcial'),
            str_contains($normalized, 'primero parcial') => 1,
            str_contains($normalized, 'segundo parcial') => 2,
            str_contains($normalized, 'tercer parcial'),
            str_contains($normalized, 'tercero parcial') => 3,
            default => null,
        };
    }

    protected function extractMaxPoints(string $column): float
    {
        if (preg_match('/puntos_totales_(?:hasta_)?(\d+(?:[\.,]\d+)?)/i', $column, $matches)) {
            return (float) str_replace(',', '.', $matches[1]);
        }

        return 100.0;
    }

    protected function looksLikeSummaryColumn(string $componentName): bool
    {
        $normalized = Str::lower($componentName);

        if (! preg_match('/\b(parcial|final|promedio|total|acumulado|calificacion|resultado)\b/u', $normalized)) {
            return false;
        }

        return ! preg_match('/\b(actividad|examen|tarea|proyecto|foro|quiz|individual|colaborativa)\b/u', $normalized);
    }

    protected function resolveWeightPercentage(float $maxPoints, float $totalMaxPoints, int $componentsCount): float
    {
        if ($totalMaxPoints > 0) {
            return round(($maxPoints / $totalMaxPoints) * 100, 2);
        }

        return round(100 / max($componentsCount, 1), 2);
    }

    protected function castScore(mixed $value): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $score = str_replace(',', '.', trim((string) $value));

        if (! is_numeric($score)) {
            return null;
        }

        return (float) $score;
    }
}

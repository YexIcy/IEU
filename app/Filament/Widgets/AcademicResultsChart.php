<?php

namespace App\Filament\Widgets;

use App\Models\AcademicPeriod;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Subject;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class AcademicResultsChart extends ChartWidget
{
    protected ?string $heading = 'Estado academico de alumnos';

    protected ?string $description = 'Distribucion actual entre aprobados, reprobados y sin calificacion.';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.academic-results-chart';

    public ?int $academicPeriodId = null;

    public ?int $groupId = null;

    public ?int $subjectId = null;

    public function updatedAcademicPeriodId(): void
    {
        $this->groupId = null;
        $this->subjectId = null;
        $this->updateChartData();
    }

    public function updatedGroupId(): void
    {
        $this->subjectId = null;
        $this->updateChartData();
    }

    public function updatedSubjectId(): void
    {
        $this->updateChartData();
    }

    public function getAcademicPeriodsProperty()
    {
        return AcademicPeriod::query()
            ->orderBy('start_date', 'desc')
            ->pluck('name', 'id');
    }

    public function getGroupsProperty()
    {
        if (! $this->academicPeriodId) {
            return collect();
        }

        return Group::query()
            ->where('academic_period_id', $this->academicPeriodId)
            ->orderBy('code')
            ->pluck('code', 'id');
    }

    public function getSubjectsProperty()
    {
        if (! $this->groupId) {
            return collect();
        }

        return Subject::query()
            ->whereHas('courseSections', fn ($q) => $q->where('group_id', $this->groupId))
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $query = Enrollment::query()->withPerformanceSummary();

        if ($this->academicPeriodId || $this->groupId || $this->subjectId) {
            $query->whereHas('courseSection', function ($q) {
                if ($this->groupId) {
                    $q->where('group_id', $this->groupId);
                } elseif ($this->academicPeriodId) {
                    $q->whereHas('group', fn ($g) => $g->where('academic_period_id', $this->academicPeriodId));
                }

                if ($this->subjectId) {
                    $q->where('subject_id', $this->subjectId);
                }
            });
        }

        $summary = DB::query()
            ->fromSub($query, 'enrollment_summary')
            ->selectRaw('
                SUM(CASE WHEN imported_components_count = 0 THEN 1 ELSE 0 END) as missing_count,
                SUM(CASE WHEN imported_components_count > 0 AND final_grade_summary < 70 THEN 1 ELSE 0 END) as failed_count,
                SUM(CASE WHEN imported_components_count > 0 AND final_grade_summary >= 70 THEN 1 ELSE 0 END) as approved_count
            ')
            ->first();

        return [
            'datasets' => [
                [
                    'label' => 'Inscripciones',
                    'data' => [
                        (int) ($summary?->approved_count ?? 0),
                        (int) ($summary?->failed_count ?? 0),
                        (int) ($summary?->missing_count ?? 0),
                    ],
                    'backgroundColor' => ['#16a34a', '#dc2626', '#94a3b8'],
                ],
            ],
            'labels' => ['Aprobados', 'Reprobados', 'Sin calificacion'],
        ];
    }
}

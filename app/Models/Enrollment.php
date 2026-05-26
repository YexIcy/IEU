<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrollment extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'date',
        ];
    }

    public function courseSection(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function groupMembership(): BelongsTo
    {
        return $this->belongsTo(GroupMembership::class);
    }

    public function gradeEntries(): HasMany
    {
        return $this->hasMany(GradeEntry::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function scopeWithPerformanceSummary(Builder $query): Builder
    {
        $periodSummary = GradeEntry::query()
            ->selectRaw('grade_entries.enrollment_id')
            ->selectRaw('grading_periods.id as grading_period_id')
            ->selectRaw('COUNT(grade_entries.id) as imported_components_count')
            ->selectRaw('grading_periods.weight_percentage as grading_period_weight')
            ->selectRaw(
                'ROUND(COALESCE(SUM(CASE '.
                'WHEN grading_components.max_points > 0 THEN '.
                '((COALESCE(grade_entries.score, 0) / grading_components.max_points) * grading_components.weight_percentage) '.
                'ELSE 0 END), 0), 2) as final_grade_summary'
            )
            ->join('grading_components', 'grading_components.id', '=', 'grade_entries.grading_component_id')
            ->join('grading_periods', 'grading_periods.id', '=', 'grading_components.grading_period_id')
            ->groupBy('grade_entries.enrollment_id', 'grading_periods.id', 'grading_periods.weight_percentage');

        $gradeSummary = GradeEntry::query()
            ->fromSub($periodSummary, 'period_summary')
            ->selectRaw('period_summary.enrollment_id')
            ->selectRaw('SUM(period_summary.imported_components_count) as imported_components_count')
            ->selectRaw('COUNT(period_summary.grading_period_id) as imported_periods_count')
            ->selectRaw(
                'ROUND(COALESCE(SUM(period_summary.final_grade_summary * period_summary.grading_period_weight) / NULLIF(SUM(period_summary.grading_period_weight), 0), 0), 2) as final_grade_summary'
            )
            ->groupBy('period_summary.enrollment_id');

        return $query
            ->leftJoinSub($gradeSummary, 'grade_summary', function ($join): void {
                $join->on('enrollments.id', '=', 'grade_summary.enrollment_id');
            })
            ->select('enrollments.*')
            ->selectRaw('COALESCE(grade_summary.imported_components_count, 0) as imported_components_count')
            ->selectRaw('COALESCE(grade_summary.imported_periods_count, 0) as imported_periods_count')
            ->selectRaw('COALESCE(grade_summary.final_grade_summary, 0) as final_grade_summary');
    }

    public function calculatePeriodScore(GradingPeriod $gradingPeriod): float
    {
        $this->loadMissing('gradeEntries.gradingComponent');

        return round(
            $this->gradeEntries
                ->filter(fn (GradeEntry $entry) => $entry->gradingComponent?->grading_period_id === $gradingPeriod->id)
                ->sum(function (GradeEntry $entry): float {
                    $component = $entry->gradingComponent;

                    if (! $component || is_null($entry->score) || $component->max_points <= 0) {
                        return 0;
                    }

                    return min(
                        ($entry->score / $component->max_points) * $component->weight_percentage,
                        (float) $component->weight_percentage,
                    );
                }),
            2,
        );
    }

    public function calculateFinalGrade(): float
    {
        return static::calculateFinalGradeForId($this->id);
    }

    public static function calculateFinalGradeForId(int $enrollmentId): float
    {
        $result = static::query()
            ->selectRaw('
                ROUND(COALESCE(SUM(
                    CASE
                        WHEN grading_components.max_points > 0 THEN
                            ((COALESCE(grade_entries.score, 0) / grading_components.max_points) * grading_components.weight_percentage * grading_periods.weight_percentage / 100)
                        ELSE 0
                    END
                ), 0), 2) as final_grade
            ')
            ->leftJoin('grade_entries', 'grade_entries.enrollment_id', '=', 'enrollments.id')
            ->leftJoin('grading_components', 'grading_components.id', '=', 'grade_entries.grading_component_id')
            ->leftJoin('grading_periods', 'grading_periods.id', '=', 'grading_components.grading_period_id')
            ->where('enrollments.id', $enrollmentId)
            ->value('final_grade');

        return (float) ($result ?? 0);
    }

    public function calculateAttendancePercentage(?GradingPeriod $gradingPeriod = null): float
    {
        $records = $this->attendanceRecords()
            ->whereHas('attendanceSession', function ($query) use ($gradingPeriod): void {
                $query->where('is_counted', true);

                if ($gradingPeriod) {
                    $query->where('grading_period_id', $gradingPeriod->id);
                }
            })
            ->get();

        $total = $records->count();

        if ($total === 0) {
            return 0;
        }

        $present = $records->whereIn('status', ['present', 'late', 'justified'])->count();

        return round(($present / $total) * 100, 2);
    }
}

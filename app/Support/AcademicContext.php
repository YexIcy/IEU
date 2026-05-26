<?php

namespace App\Support;

use App\Models\AcademicPeriod;
use App\Models\CourseSection;
use App\Models\Group;
use App\Models\Subject;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class AcademicContext
{
    protected static int $cacheTtl = 300;

    public static function academicPeriodOptions(): array
    {
        return Cache::remember('academic_period_options', static::$cacheTtl, fn () => AcademicPeriod::query()
            ->orderByDesc('start_date')
            ->get()
            ->mapWithKeys(fn (AcademicPeriod $period): array => [
                $period->id => trim(collect([$period->code, $period->name])->filter()->implode(' - ')),
            ])
            ->all());
    }

    public static function groupOptions(?int $academicPeriodId = null): array
    {
        $cacheKey = 'group_options_'.($academicPeriodId ?? 'all');

        return Cache::remember($cacheKey, static::$cacheTtl, fn () => Group::query()
            ->with(['academicPeriod', 'program'])
            ->when($academicPeriodId, fn ($query) => $query->where('academic_period_id', $academicPeriodId))
            ->orderBy('code')
            ->get()
            ->mapWithKeys(fn (Group $group): array => [
                $group->id => trim(collect([
                    $group->academicPeriod?->code,
                    $group->code,
                    $group->program?->name,
                ])->filter()->implode(' | ')),
            ])
            ->all());
    }

    public static function subjectOptions(?int $groupId = null): array
    {
        if ($groupId) {
            $cacheKey = 'subject_options_group_'.$groupId;

            return Cache::remember($cacheKey, static::$cacheTtl, fn () => self::loadSubjectOptionsForGroup($groupId));
        }

        return Cache::remember('subject_options_all', static::$cacheTtl, fn () => Subject::query()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Subject $subject): array => [
                $subject->id => trim(collect([$subject->code, $subject->name])->filter()->implode(' - ')),
            ])
            ->all());
    }

    protected static function loadSubjectOptionsForGroup(int $groupId): array
    {
        $group = Group::query()
            ->with([
                'academicPeriod.subjects',
                'courseSections.subject',
            ])
            ->find($groupId);

        if (! $group) {
            return [];
        }

        $subjects = collect()
            ->merge($group->academicPeriod?->subjects ?? collect())
            ->merge($group->courseSections->pluck('subject'))
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        return $subjects
            ->mapWithKeys(fn (Subject $subject): array => [
                $subject->id => trim(collect([$subject->code, $subject->name])->filter()->implode(' - ')),
            ])
            ->all();
    }

    public static function resolveCourseSectionId(?int $groupId, ?int $subjectId): ?int
    {
        if (! $groupId || ! $subjectId) {
            return null;
        }

        return CourseSection::query()
            ->where('group_id', $groupId)
            ->where('subject_id', $subjectId)
            ->value('id');
    }

    public static function courseSectionLabel(CourseSection $courseSection): string
    {
        return trim(collect([
            $courseSection->group?->academicPeriod?->code,
            $courseSection->group?->code,
            $courseSection->subject?->name,
        ])->filter()->implode(' | '));
    }

    public static function resolveUploadedFilePath(string $file): ?string
    {
        $paths = collect([
            public_path('storage/'.$file),
            storage_path('app/public/'.$file),
            storage_path('app/private/'.$file),
            storage_path('app/'.$file),
            $file,
        ])
            ->filter()
            ->unique()
            ->values();

        foreach ($paths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        foreach (['public', 'local'] as $disk) {
            if (! Storage::disk($disk)->exists($file)) {
                continue;
            }

            return Storage::disk($disk)->path($file);
        }

        return null;
    }
}

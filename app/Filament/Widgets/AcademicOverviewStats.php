<?php

namespace App\Filament\Widgets;

use App\Models\AcademicPeriod;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TeacherProfile;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AcademicOverviewStats extends StatsOverviewWidget
{
    protected ?string $heading = 'Resumen academico';

    protected ?string $description = 'Vista general del sistema academico y su operacion actual.';

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $activePeriods = AcademicPeriod::query()->where('is_active', true)->count();
        $activeStudents = Student::query()->where('is_active', true)->count();
        $activeTeachers = TeacherProfile::query()->where('is_active', true)->count();
        $activeSections = CourseSection::query()->where('status', 'active')->count();
        $enrollments = Enrollment::query()->count();
        $gradedEnrollments = Enrollment::query()
            ->withPerformanceSummary()
            ->where('imported_components_count', '>', 0)
            ->count();

        return [
            Stat::make('Cuatrimestres activos', number_format($activePeriods))
                ->description('Periodos vigentes para operacion academica')
                ->icon('heroicon-o-calendar-days')
                ->color('primary'),
            Stat::make('Alumnos activos', number_format($activeStudents))
                ->description('Alumnos dados de alta en el sistema')
                ->icon('heroicon-o-user-group')
                ->color('success'),
            Stat::make('Docentes activos', number_format($activeTeachers))
                ->description('Perfiles docentes disponibles')
                ->icon('heroicon-o-academic-cap')
                ->color('info'),
            Stat::make('Secciones activas', number_format($activeSections))
                ->description('Materias abiertas por grupo')
                ->icon('heroicon-o-rectangle-stack')
                ->color('warning'),
            Stat::make('Inscripciones', number_format($enrollments))
                ->description('Relaciones alumno-materia registradas')
                ->icon('heroicon-o-clipboard-document-list')
                ->color('gray'),
            Stat::make('Con calificacion cargada', number_format($gradedEnrollments))
                ->description('Inscripciones con al menos un parcial importado')
                ->icon('heroicon-o-chart-bar')
                ->color('success'),
        ];
    }
}

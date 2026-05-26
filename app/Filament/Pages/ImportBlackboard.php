<?php

namespace App\Filament\Pages;

use App\Imports\CourseSectionsImport;
use App\Imports\GradesImport;
use App\Imports\StudentsImport;
use App\Support\AcademicContext;
use BackedEnum;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class ImportBlackboard extends Page implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    protected static ?string $title = 'Importar Blackboard';

    protected static ?string $navigationLabel = 'Importar Blackboard';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion academica';

    protected static ?int $navigationSort = 1;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected string $view = 'filament.pages.import-blackboard';

    protected function getActions(): array
    {
        return [
            \Filament\Actions\CreateAction::make('importStudents')
                ->label('Importar alumnos')
                ->icon('heroicon-o-user-plus')
                ->color('primary')
                ->form([
                    FileUpload::make('file')
                        ->label('Archivo CSV')
                        ->acceptedFileTypes(['text/csv', 'application/vnd.ms-excel'])
                        ->required(),
                ])
                ->action(function (array $data) {
                    $this->processImport('students', $data['file']);
                }),

            // \Filament\Actions\CreateAction::make('importCourses')
            //     ->label('Importar secciones')
            //     ->icon('heroicon-o-academic-cap')
            //     ->color('warning')
            //     ->form([
            //         FileUpload::make('file')
            //             ->label('Archivo CSV')
            //             ->acceptedFileTypes(['text/csv', 'application/vnd.ms-excel'])
            //             ->required(),
            //     ])
            //     ->action(function (array $data) {
            //         $this->processImport('courses', $data['file']);
            //     }),

            \Filament\Actions\CreateAction::make('importGrades')
                ->label('Importar calificaciones')
                ->icon('heroicon-o-chart-bar')
                ->color('success')
                ->form($this->gradeImportForm())
                ->action(function (array $data) {
                    $courseSectionId = AcademicContext::resolveCourseSectionId(
                        isset($data['group_id']) ? (int) $data['group_id'] : null,
                        isset($data['subject_id']) ? (int) $data['subject_id'] : null,
                    );

                    if (! $courseSectionId) {
                        $this->sendNotification(
                            'Error',
                            'No existe una seccion creada para la combinacion de cuatrimestre, grupo y materia seleccionada.',
                            'danger',
                        );

                        return;
                    }

                    $this->processImport('grades', $data['file'], $courseSectionId);
                }),
        ];
    }

    protected function gradeImportForm(): array
    {
        return [
            Select::make('academic_period_id')
                ->label('Cuatrimestre')
                ->options(fn (): array => AcademicContext::academicPeriodOptions())
                ->live()
                ->afterStateUpdated(function (Set $set): void {
                    $set('group_id', null);
                    $set('subject_id', null);
                })
                ->required(),
            Select::make('group_id')
                ->label('Grupo')
                ->options(fn (Get $get): array => AcademicContext::groupOptions(
                    $get('academic_period_id') ? (int) $get('academic_period_id') : null,
                ))
                ->disabled(fn (Get $get): bool => blank($get('academic_period_id')))
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('subject_id', null))
                ->required(),
            Select::make('subject_id')
                ->label('Materia')
                ->options(fn (Get $get): array => AcademicContext::subjectOptions(
                    $get('group_id') ? (int) $get('group_id') : null,
                ))
                ->disabled(fn (Get $get): bool => blank($get('group_id')))
                ->required(),
            FileUpload::make('file')
                ->label('Archivo CSV')
                ->acceptedFileTypes(['text/csv', 'application/vnd.ms-excel'])
                ->helperText('El parcial se detecta automaticamente desde los encabezados del archivo Blackboard.')
                ->required(),
        ];
    }

    protected function processImport(string $type, string $file, ?int $courseSectionId = null): void
    {
        $filePath = AcademicContext::resolveUploadedFilePath($file);

        if (! $filePath) {
            $this->sendNotification('Error', 'Archivo no encontrado: '.$file, 'danger');

            return;
        }

        try {
            $importClass = match ($type) {
                'students' => new StudentsImport,
                'courses' => new CourseSectionsImport,
                'grades' => new GradesImport($courseSectionId ?? 0),
            };

            Excel::import($importClass, $filePath);

            $message = match ($type) {
                'students' => 'Alumnos importados',
                'courses' => 'Secciones importadas',
                'grades' => 'Calificaciones importadas',
            };

            $this->sendNotification('Exito', $message, 'success');
        } catch (\Throwable $e) {
            Log::error('Import error: '.$e->getMessage());
            $this->sendNotification('Error', $e->getMessage(), 'danger');
        }
    }

    protected function sendNotification(string $title, string $body, string $type): void
    {
        \Filament\Notifications\Notification::make()
            ->title($title)
            ->body($body)
            ->{$type}()
            ->send();
    }
}

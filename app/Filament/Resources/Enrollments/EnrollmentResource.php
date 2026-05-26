<?php

namespace App\Filament\Resources\Enrollments;

use App\Filament\Resources\Enrollments\Pages\ManageEnrollments;
use App\Imports\GradesImport;
use App\Models\Enrollment;
use App\Support\AcademicContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class EnrollmentResource extends Resource
{
    protected const PASSING_GRADE = 70.0;

    protected static ?string $model = Enrollment::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion academica';

    protected static ?string $navigationLabel = 'Concentrado academico';

    protected static ?int $navigationSort = 80;

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $modelLabel = 'seguimiento academico';

    protected static ?string $pluralModelLabel = 'seguimiento academico';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Inscripcion')
                ->columns(2)
                ->schema([
                    Select::make('student_id')
                        ->label('Alumno')
                        ->relationship('student', 'full_name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('course_section_id')
                        ->label('Materia asignada')
                        ->relationship('courseSection', 'id')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->display_name)
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('group_membership_id')
                        ->label('Membresia de grupo')
                        ->relationship('groupMembership', 'id')
                        ->searchable()
                        ->preload(),
                    DatePicker::make('enrolled_at')
                        ->label('Fecha de inscripcion'),
                    Select::make('enrollment_source')
                        ->label('Origen')
                        ->options([
                            'manual' => 'Manual',
                            'import' => 'Importacion',
                        ])
                        ->required(),
                    Select::make('status')
                        ->label('Estado')
                        ->options([
                            'active' => 'Activa',
                            'inactive' => 'Inactiva',
                            'dropped' => 'Baja',
                        ])
                        ->required(),
                    Textarea::make('notes')
                        ->label('Notas')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with([
                    'student',
                    'courseSection.group.academicPeriod',
                    'courseSection.subject',
                    'courseSection.teacher',
                ])
            )
            ->columns([
                TextColumn::make('student.matricula')
                    ->label('Matricula')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.full_name')
                    ->label('Alumno')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('courseSection.group.academicPeriod.code')
                    ->label('Cuatrimestre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('courseSection.group.code')
                    ->label('Grupo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('courseSection.subject.name')
                    ->label('Materia')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('courseSection.teacher.name')
                    ->label('Docente')
                    ->placeholder('Sin asignar')
                    ->toggleable(),
                TextColumn::make('imported_components_count')
                    ->label('Actividades')
                    ->badge()
                    ->alignCenter(),
                TextColumn::make('final_grade_summary')
                    ->label('Calificacion final')
                    ->toggleable(),
                TextColumn::make('academic_result')
                    ->label('Resultado')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label('Cuatrimestre')
                    ->options(fn (): array => AcademicContext::academicPeriodOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        return $query->when($value, function (Builder $query, mixed $value): Builder {
                            return $query->whereHas(
                                'courseSection.group',
                                fn (Builder $groupQuery): Builder => $groupQuery->where('academic_period_id', $value),
                            );
                        });
                    }),
                SelectFilter::make('group_id')
                    ->label('Grupo')
                    ->options(fn (): array => AcademicContext::groupOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        return $query->when($value, function (Builder $query, mixed $value): Builder {
                            return $query->whereHas(
                                'courseSection',
                                fn (Builder $courseSectionQuery): Builder => $courseSectionQuery->where('group_id', $value),
                            );
                        });
                    }),
                SelectFilter::make('subject_id')
                    ->label('Materia')
                    ->options(fn (): array => AcademicContext::subjectOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        return $query->when($value, function (Builder $query, mixed $value): Builder {
                            return $query->whereHas(
                                'courseSection',
                                fn (Builder $courseSectionQuery): Builder => $courseSectionQuery->where('subject_id', $value),
                            );
                        });
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                Action::make('importGrades')
                    ->label('Importar desde Blackboard')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->form(static::gradeImportForm())
                    ->successRedirectUrl(static::getUrl())
                    ->action(function (array $data) {
                        $courseSectionId = AcademicContext::resolveCourseSectionId(
                            isset($data['group_id']) ? (int) $data['group_id'] : null,
                            isset($data['subject_id']) ? (int) $data['subject_id'] : null,
                        );

                        if (! $courseSectionId) {
                            \Filament\Notifications\Notification::make()
                                ->title('Importacion no disponible')
                                ->body('Primero crea la seccion de esa materia dentro del grupo seleccionado.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $file = AcademicContext::resolveUploadedFilePath($data['file']);

                        if (! $file) {
                            \Filament\Notifications\Notification::make()
                                ->title('Archivo no encontrado')
                                ->body('El archivo subido no pudo localizarse en el almacenamiento.')
                                ->danger()
                                ->send();

                            return;
                        }

                        Excel::import(new GradesImport($courseSectionId), $file);

                        \Filament\Notifications\Notification::make()
                            ->title('Importacion completada')
                            ->body('Las calificaciones han sido importadas exitosamente.')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->paginationPageOptions([25, 50, 100]);
    }

    protected static function gradeImportForm(): array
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
                ->label('Archivo CSV/XLSX')
                ->acceptedFileTypes(['text/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                ->helperText('El sistema detecta automaticamente si el archivo corresponde a primer, segundo o tercer parcial.')
                ->required(),
        ];
    }

    public static function getEagerLoad(): array
    {
        return [
            'student',
            'courseSection.group',
            'courseSection.group.academicPeriod',
            'courseSection.subject',
            'courseSection.teacher',
            'courseSection.gradingPeriods',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEnrollments::route('/'),
        ];
    }
}

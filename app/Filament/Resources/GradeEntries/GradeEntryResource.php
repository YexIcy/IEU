<?php

namespace App\Filament\Resources\GradeEntries;

use App\Filament\Resources\Concerns\RegistersNavigationWhenRecordsExist;
use App\Filament\Resources\GradeEntries\Pages\ManageGradeEntries;
use App\Imports\GradesImport;
use App\Models\GradeEntry;
use App\Models\GradingPeriod;
use App\Support\AcademicContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class GradeEntryResource extends Resource
{
    use RegistersNavigationWhenRecordsExist;

    protected static ?string $model = GradeEntry::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion academica';

    protected static ?string $navigationLabel = 'Detalle de calificaciones';

    protected static ?int $navigationSort = 90;

    protected static ?string $recordTitleAttribute = 'score';

    protected static ?string $modelLabel = 'calificacion';

    protected static ?string $pluralModelLabel = 'calificaciones';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Entrada de calificacion')
                ->columns(2)
                ->schema([
                    Select::make('enrollment_id')
                        ->label('Inscripcion')
                        ->relationship('enrollment', 'id')
                        ->required()
                        ->searchable(),
                    Select::make('grading_component_id')
                        ->label('Componente')
                        ->relationship('gradingComponent', 'name')
                        ->required(),
                    TextInput::make('score')
                        ->label('Puntaje')
                        ->numeric(),
                    Toggle::make('was_submitted')
                        ->label('Enviado'),
                    DatePicker::make('submitted_at')
                        ->label('Fecha de envio'),
                    Textarea::make('feedback')
                        ->label('Retroalimentacion')
                        ->rows(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('enrollment.student.full_name')
                    ->label('Alumno')
                    ->searchable(),
                TextColumn::make('enrollment.courseSection.group.academicPeriod.code')
                    ->label('Cuatrimestre')
                    ->toggleable(),
                TextColumn::make('enrollment.courseSection.group.code')
                    ->label('Grupo')
                    ->searchable(),
                TextColumn::make('enrollment.courseSection.subject.name')
                    ->label('Materia')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('gradingComponent.gradingPeriod.name')
                    ->label('Parcial')
                    ->badge(),
                TextColumn::make('gradingComponent.name')
                    ->label('Componente')
                    ->searchable(),
                TextColumn::make('score')
                    ->label('Puntaje'),
                // BadgeColumn::make('was_submitted')
                //     ->label('Enviado')
                //     ->colors([
                //         'success' => true,
                //         'danger' => false,
                //     ])
                //     ->formatStateUsing(fn (bool $state): string => $state ? 'Enviado' : 'Pendiente'),
                // TextColumn::make('submitted_at')
                //     ->label('Fecha de envio')
                //     ->dateTime(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label('Cuatrimestre')
                    ->options(fn (): array => AcademicContext::academicPeriodOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        return $query->when($value, function (Builder $query, mixed $value): Builder {
                            return $query->whereHas(
                                'enrollment.courseSection.group',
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
                                'enrollment.courseSection',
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
                                'enrollment.courseSection',
                                fn (Builder $courseSectionQuery): Builder => $courseSectionQuery->where('subject_id', $value),
                            );
                        });
                    }),
                SelectFilter::make('grading_period_id')
                    ->label('Parcial')
                    ->options(fn (): array => GradingPeriod::query()->orderBy('sequence')->pluck('name', 'id')->all())
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        return $query->when($value, function (Builder $query, mixed $value): Builder {
                            return $query->whereHas(
                                'gradingComponent',
                                fn (Builder $gradingComponentQuery): Builder => $gradingComponentQuery->where('grading_period_id', $value),
                            );
                        });
                    }),
                SelectFilter::make('grading_component_id')
                    ->label('Componente')
                    ->relationship('gradingComponent', 'name'),
                SelectFilter::make('was_submitted')
                    ->label('Enviado')
                    ->options([
                        1 => 'Si',
                        0 => 'No',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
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
            'enrollment.student',
            'enrollment.courseSection.group.academicPeriod',
            'enrollment.courseSection.subject',
            'gradingComponent.gradingPeriod',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGradeEntries::route('/'),
        ];
    }
}

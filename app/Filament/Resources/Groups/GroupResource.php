<?php

namespace App\Filament\Resources\Groups;

use App\Filament\Resources\Groups\Pages\ManageGroups;
use App\Models\CourseSection;
use App\Models\Group;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class GroupResource extends Resource
{
    protected static ?string $model = Group::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion academica';

    protected static ?string $navigationLabel = 'Grupos';

    protected static ?int $navigationSort = 15;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $modelLabel = 'grupo';

    protected static ?string $pluralModelLabel = 'grupos';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del grupo')
                ->columns(2)
                ->schema([
                    Select::make('academic_period_id')
                        ->label('Cuatrimestre')
                        ->relationship('academicPeriod', 'name')
                        ->getOptionLabelFromRecordUsing(fn ($record) => trim(collect([$record->code, $record->name])->filter()->implode(' - ')))
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('program_id')
                        ->label('Programa')
                        ->relationship('program', 'name')
                        ->getOptionLabelFromRecordUsing(fn ($record) => trim(collect([$record->code, $record->name])->filter()->implode(' - ')))
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('code')
                        ->label('Clave del grupo')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('name')
                        ->label('Nombre')
                        ->maxLength(255),
                    TextInput::make('semester_number')
                        ->label('Cuatrimestre numerico')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12),
                    Select::make('shift')
                        ->label('Turno')
                        ->options([
                            'matutino' => 'Matutino',
                            'vespertino' => 'Vespertino',
                            'mixto' => 'Mixto',
                            'sabatino' => 'Sabatino',
                        ]),
                    TextInput::make('campus')
                        ->label('Campus')
                        ->maxLength(255),
                    Toggle::make('is_active')
                        ->label('Activo')
                        ->inline(false)
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['academicPeriod.subjects', 'program', 'courseSections.subject', 'memberships.student'])
                ->withCount(['memberships', 'courseSections'])
            )
            ->columns([
                TextColumn::make('code')
                    ->label('Clave')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->placeholder('Sin nombre')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('academicPeriod.code')
                    ->label('Cuatrimestre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('program.name')
                    ->label('Programa')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('shift')
                    ->label('Turno')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('memberships_count')
                    ->label('Alumnos')
                    ->badge()
                    ->sortable(),
                TextColumn::make('students_preview')
                    ->label('Alumnos vinculados')
                    ->getStateUsing(fn (Group $record): string => $record->memberships
                        ->take(3)
                        ->map(fn ($membership) => $membership->student?->full_name)
                        ->filter()
                        ->implode(', ') ?: 'Sin alumnos')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('academic_period_subjects_count')
                    ->label('Materias del cuatri')
                    ->badge()
                    ->getStateUsing(fn (Group $record): int => $record->academicPeriod?->subjects?->count() ?? 0),
                TextColumn::make('course_sections_count')
                    ->label('Secciones')
                    ->badge()
                    ->sortable(),
                TextColumn::make('sections_summary')
                    ->label('Materias / secciones')
                    ->getStateUsing(fn (Group $record): string => $record->courseSections
                        ->take(4)
                        ->map(fn (CourseSection $section) => $section->subject?->name ?? $section->code)
                        ->filter()
                        ->implode(', ') ?: 'Sin secciones')
                    ->wrap(),
                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label('Cuatrimestre')
                    ->relationship('academicPeriod', 'name'),
                SelectFilter::make('program_id')
                    ->label('Programa')
                    ->relationship('program', 'name'),
                SelectFilter::make('is_active')
                    ->label('Estado')
                    ->options([
                        1 => 'Activo',
                        0 => 'Inactivo',
                    ]),
            ])
            ->recordActions([
                Action::make('manageStudents')
                    ->label('Alumnos')
                    ->icon('heroicon-o-user-group')
                    ->color('primary')
                    ->modalHeading(fn (Group $record): string => 'Alumnos del grupo '.$record->code)
                    ->modalDescription('Selecciona los alumnos que pertenecen a este grupo.')
                    ->modalWidth('3xl')
                    ->fillForm(fn (Group $record): array => [
                        'student_ids' => $record->memberships()
                            ->where('status', 'active')
                            ->pluck('student_id')
                            ->all(),
                    ])
                    ->form([
                        Select::make('student_ids')
                            ->label('Alumnos')
                            ->options(fn (): array => Student::query()
                                ->where('is_active', true)
                                ->orderBy('full_name')
                                ->get()
                                ->mapWithKeys(fn (Student $student): array => [
                                    $student->id => trim(collect([$student->matricula, $student->full_name])->filter()->implode(' - ')),
                                ])
                                ->all())
                            ->multiple()
                            ->searchable()
                            ->preload(),
                    ])
                    ->action(function (array $data, Group $record): void {
                        $selectedStudentIds = collect($data['student_ids'] ?? [])
                            ->map(fn (mixed $id): int => (int) $id)
                            ->unique()
                            ->values();

                        $memberships = $record->memberships()->with('enrollments')->get()->keyBy('student_id');

                        foreach ($selectedStudentIds as $studentId) {
                            $membership = $memberships->get($studentId);

                            if ($membership) {
                                $membership->update([
                                    'status' => 'active',
                                    'joined_at' => $membership->joined_at ?? now()->toDateString(),
                                ]);

                                continue;
                            }

                            $record->memberships()->create([
                                'student_id' => $studentId,
                                'joined_at' => now()->toDateString(),
                                'status' => 'active',
                            ]);
                        }

                        foreach ($memberships as $membership) {
                            if ($selectedStudentIds->contains($membership->student_id)) {
                                continue;
                            }

                            if ($membership->enrollments->isNotEmpty()) {
                                $membership->update(['status' => 'inactive']);

                                continue;
                            }

                            $membership->delete();
                        }
                    }),
                Action::make('generateSections')
                    ->label('Generar materias')
                    ->icon('heroicon-o-book-open')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Group $record): string => 'Generar materias para '.$record->code)
                    ->modalDescription('Se crearán las secciones del grupo usando las materias asignadas al cuatrimestre.')
                    ->action(function (array $data, Group $record): void {
                        $record->loadMissing('academicPeriod.subjects');

                        $subjects = $record->academicPeriod?->subjects ?? collect();

                        if ($subjects->isEmpty()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Sin materias asignadas')
                                ->body('Primero asigna materias al cuatrimestre de este grupo.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $created = 0;
                        $existing = 0;

                        foreach ($subjects as $subject) {
                            $section = CourseSection::query()->firstOrCreate(
                                [
                                    'group_id' => $record->id,
                                    'subject_id' => $subject->id,
                                ],
                                [
                                    'code' => $record->code.'-'.$subject->code,
                                    'status' => 'active',
                                    'starts_at' => $record->academicPeriod?->start_date,
                                    'ends_at' => $record->academicPeriod?->end_date,
                                ],
                            );

                            if ($section->wasRecentlyCreated) {
                                $created++;
                            } else {
                                $existing++;
                            }
                        }

                        \Filament\Notifications\Notification::make()
                            ->title('Materias del grupo actualizadas')
                            ->body("Secciones creadas: {$created}. Ya existentes: {$existing}.")
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('code');
    }

    public static function getEagerLoad(): array
    {
        return [
            'academicPeriod',
            'program',
            'memberships.student',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGroups::route('/'),
        ];
    }
}

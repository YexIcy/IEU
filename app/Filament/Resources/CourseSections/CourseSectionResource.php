<?php

namespace App\Filament\Resources\CourseSections;

use App\Filament\Resources\Concerns\RegistersNavigationWhenRecordsExist;
use App\Filament\Resources\CourseSections\Pages\ManageCourseSections;
use App\Imports\CourseSectionsImport;
use App\Models\CourseSection;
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
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class CourseSectionResource extends Resource
{
    use RegistersNavigationWhenRecordsExist;

    protected static ?string $model = CourseSection::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion academica';

    protected static ?string $navigationLabel = 'Secciones';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'display_name';

    protected static ?string $modelLabel = 'seccion';

    protected static ?string $pluralModelLabel = 'secciones';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos de la seccion')
                ->columns(2)
                ->schema([
                    Select::make('group_id')
                        ->label('Grupo')
                        ->relationship('group', 'code')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('subject_id')
                        ->label('Materia')
                        ->relationship('subject', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('teacher_id')
                        ->label('Docente')
                        ->relationship('teacher', 'name')
                        ->searchable()
                        ->preload(),
                    TextInput::make('code')
                        ->label('Clave interna')
                        ->maxLength(255),
                    // TextInput::make('blackboard_course_key')
                    //     ->label('Clave Blackboard')
                    //     ->maxLength(255)
                    //     ->unique(ignoreRecord: true),
                    // TextInput::make('blackboard_course_name')
                    //     ->label('Nombre Blackboard')
                    //     ->maxLength(255),
                    Select::make('status')
                        ->label('Estado')
                        ->options([
                            'draft' => 'Borrador',
                            'active' => 'Activa',
                            'archived' => 'Archivada',
                        ])
                        ->required(),
                    DatePicker::make('starts_at')
                        ->label('Inicio'),
                    DatePicker::make('ends_at')
                        ->label('Fin'),
                    TextInput::make('session_length_hours')
                        ->label('Duracion (horas)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12),
                    TextInput::make('periods_per_week')
                        ->label('Periodos por semana')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')
                    ->label('Seccion')
                    ->getStateUsing(fn (CourseSection $record): string => $record->display_name ?: ($record->code ?? 'Sin nombre'))
                    ->searchable(query: function ($query, string $search) {
                        return $query
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('blackboard_course_key', 'like', "%{$search}%")
                            ->orWhere('blackboard_course_name', 'like', "%{$search}%")
                            ->orWhereHas('subject', fn ($subjectQuery) => $subjectQuery->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('group', fn ($groupQuery) => $groupQuery->where('code', 'like', "%{$search}%"));
                    })
                    ->wrap(),
                TextColumn::make('teacher.name')
                    ->label('Docente')
                    ->placeholder('Sin asignar')
                    ->searchable(),
                TextColumn::make('group.program.code')
                    ->label('Programa')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'active' => 'Activa',
                        'archived' => 'Archivada',
                        default => 'Borrador',
                    }),
                TextColumn::make('starts_at')
                    ->label('Inicio')
                    ->date(),
                TextColumn::make('ends_at')
                    ->label('Fin')
                    ->date(),
                TextColumn::make('session_length_hours')
                    ->label('Horas')
                    ->placeholder('-'),
                TextColumn::make('periods_per_week')
                    ->label('Periodos/semana')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'draft' => 'Borrador',
                        'active' => 'Activa',
                        'archived' => 'Archivada',
                    ]),
                SelectFilter::make('teacher_id')
                    ->label('Docente')
                    ->relationship('teacher', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                Action::make('importCourseSections')
                    ->label('Importar desde Blackboard')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->form([
                        FileUpload::make('file')
                            ->label('Archivo CSV/XLSX')
                            ->acceptedFileTypes(['text/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $file = AcademicContext::resolveUploadedFilePath($data['file']);

                        if (! $file) {
                            \Filament\Notifications\Notification::make()
                                ->title('Archivo no encontrado')
                                ->body('El archivo subido no pudo localizarse en el almacenamiento.')
                                ->danger()
                                ->send();

                            return;
                        }

                        Excel::import(new CourseSectionsImport, $file);

                        \Filament\Notifications\Notification::make()
                            ->title('Importacion completada')
                            ->body('Las secciones de curso han sido importadas exitosamente.')
                            ->success()
                            ->send();
                    }),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('starts_at', 'desc')
            ->paginationPageOptions([25, 50, 100]);
    }

    public static function getEagerLoad(): array
    {
        return [
            'group',
            'group.academicPeriod',
            'group.program',
            'subject',
            'teacher',
            'gradingPeriods',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCourseSections::route('/'),
        ];
    }
}

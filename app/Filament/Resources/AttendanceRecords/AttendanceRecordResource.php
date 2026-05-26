<?php

namespace App\Filament\Resources\AttendanceRecords;

use App\Filament\Resources\AttendanceRecords\Pages\ManageAttendanceRecords;
use App\Filament\Resources\Concerns\RegistersNavigationWhenRecordsExist;
use App\Models\AttendanceRecord;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AttendanceRecordResource extends Resource
{
    use RegistersNavigationWhenRecordsExist;

    protected static ?string $model = AttendanceRecord::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion academica';

    protected static ?string $navigationLabel = 'Asistencia';

    protected static ?int $navigationSort = 80;

    protected static ?string $recordTitleAttribute = 'status';

    protected static ?string $modelLabel = 'registro de asistencia';

    protected static ?string $pluralModelLabel = 'registros de asistencia';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Registro')
                ->columns(2)
                ->schema([
                    Select::make('attendance_session_id')
                        ->label('Sesion')
                        ->relationship('attendanceSession', 'title')
                        ->required(),
                    Select::make('enrollment_id')
                        ->label('Inscripcion')
                        ->relationship('enrollment', 'id')
                        ->required()
                        ->searchable(),
                    Select::make('status')
                        ->label('Estado')
                        ->options([
                            'present' => 'Presente',
                            'absent' => 'Ausente',
                            'late' => 'Tarde',
                            'justified' => 'Justificado',
                        ])
                        ->required(),
                    TextInput::make('score')
                        ->label('Puntaje')
                        ->numeric(),
                    Textarea::make('notes')
                        ->label('Notas')
                        ->rows(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('attendanceSession.title')
                    ->label('Sesion')
                    ->searchable(),
                TextColumn::make('enrollment.student.full_name')
                    ->label('Alumno')
                    ->searchable(),
                BadgeColumn::make('status')
                    ->label('Estado')
                    ->colors([
                        'success' => 'present',
                        'danger' => 'absent',
                        'warning' => 'late',
                        'secondary' => 'justified',
                    ]),
                TextColumn::make('score')
                    ->label('Puntaje'),
                TextColumn::make('notes')
                    ->label('Notas')
                    ->limit(30),
            ])
            ->filters([
                SelectFilter::make('attendance_session_id')
                    ->label('Sesion')
                    ->relationship('attendanceSession', 'title'),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'present' => 'Presente',
                        'absent' => 'Ausente',
                        'late' => 'Tarde',
                        'justified' => 'Justificado',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->paginationPageOptions([25, 50, 100]);
    }

    public static function getEagerLoad(): array
    {
        return [
            'attendanceSession.courseSection',
            'enrollment.student',
            'enrollment.courseSection.group',
            'enrollment.courseSection.subject',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAttendanceRecords::route('/'),
        ];
    }
}

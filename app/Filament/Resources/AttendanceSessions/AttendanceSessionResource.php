<?php

namespace App\Filament\Resources\AttendanceSessions;

use App\Filament\Resources\AttendanceSessions\Pages\ManageAttendanceSessions;
use App\Filament\Resources\Concerns\RegistersNavigationWhenRecordsExist;
use App\Models\AttendanceSession;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
use UnitEnum;

class AttendanceSessionResource extends Resource
{
    use RegistersNavigationWhenRecordsExist;

    protected static ?string $model = AttendanceSession::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion academica';

    protected static ?string $navigationLabel = 'Sesiones de asistencia';

    protected static ?int $navigationSort = 70;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'sesion de asistencia';

    protected static ?string $pluralModelLabel = 'sesiones de asistencia';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos de la sesion')
                ->columns(2)
                ->schema([
                    Select::make('course_section_id')
                        ->label('Seccion')
                        ->relationship('courseSection', 'id')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->display_name)
                        ->required(),
                    Select::make('grading_period_id')
                        ->label('Periodo de calificacion')
                        ->relationship('gradingPeriod', 'name')
                        ->nullable(),
                    TextInput::make('title')
                        ->label('Titulo')
                        ->maxLength(255),
                    DatePicker::make('session_date')
                        ->label('Fecha')
                        ->required(),
                    TextInput::make('week_number')
                        ->label('Semana')
                        ->numeric(),
                    TextInput::make('day_label')
                        ->label('Dia'),
                    Toggle::make('is_counted')
                        ->label('Contar para asistencia'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('courseSection.display_name')
                    ->label('Seccion')
                    ->getStateUsing(fn ($record) => $record->courseSection?->display_name)
                    ->searchable(query: function ($query, $data) {
                        return $query->whereHas('courseSection', function ($courseSectionQuery) use ($data) {
                            $courseSectionQuery
                                ->where('code', 'like', "%{$data}%")
                                ->orWhereHas('subject', fn ($subjectQuery) => $subjectQuery->where('name', 'like', "%{$data}%"))
                                ->orWhereHas('group', fn ($groupQuery) => $groupQuery->where('code', 'like', "%{$data}%"));
                        });
                    }),
                TextColumn::make('gradingPeriod.name')
                    ->label('Periodo')
                    ->searchable(),
                TextColumn::make('title')
                    ->label('Titulo')
                    ->wrap(),
                TextColumn::make('session_date')
                    ->label('Fecha')
                    ->date(),
                IconColumn::make('is_counted')
                    ->label('Contado')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('course_section_id')
                    ->label('Seccion')
                    ->relationship('courseSection', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->display_name),
                SelectFilter::make('grading_period_id')
                    ->label('Periodo')
                    ->relationship('gradingPeriod', 'name'),
                SelectFilter::make('is_counted')
                    ->label('Contado')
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
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('session_date')
            ->paginationPageOptions([25, 50, 100]);
    }

    public static function getEagerLoad(): array
    {
        return [
            'courseSection.group',
            'courseSection.subject',
            'gradingPeriod',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAttendanceSessions::route('/'),
        ];
    }
}

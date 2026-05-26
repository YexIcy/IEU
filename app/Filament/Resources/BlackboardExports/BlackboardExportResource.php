<?php

namespace App\Filament\Resources\BlackboardExports;

use App\Filament\Resources\BlackboardExports\Pages\ManageBlackboardExports;
use App\Filament\Resources\Concerns\RegistersNavigationWhenRecordsExist;
use App\Models\BlackboardExport;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class BlackboardExportResource extends Resource
{
    use RegistersNavigationWhenRecordsExist;

    protected static ?string $model = BlackboardExport::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion academica';

    protected static ?string $navigationLabel = 'Exportaciones';

    protected static ?int $navigationSort = 95;

    protected static ?string $recordTitleAttribute = 'file_name';

    protected static ?string $modelLabel = 'exportacion Blackboard';

    protected static ?string $pluralModelLabel = 'exportaciones Blackboard';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Exportacion')
                ->columns(2)
                ->schema([
                    Select::make('course_section_id')
                        ->label('Seccion')
                        ->relationship('courseSection', 'id')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->display_name)
                        ->required(),
                    Select::make('grading_period_id')
                        ->label('Periodo')
                        ->relationship('gradingPeriod', 'name')
                        ->nullable(),
                    Select::make('generated_by')
                        ->label('Generado por')
                        ->relationship('generatedBy', 'name')
                        ->nullable(),
                    Select::make('export_type')
                        ->label('Tipo')
                        ->options([
                            'grades' => 'Calificaciones',
                            'attendance' => 'Asistencia',
                        ])
                        ->required(),
                    TextInput::make('file_name')
                        ->label('Nombre de archivo')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('rows_exported')
                        ->label('Filas exportadas')
                        ->numeric(),
                    Select::make('status')
                        ->label('Estado')
                        ->options([
                            'generated' => 'Generado',
                            'failed' => 'Error',
                            'pending' => 'Pendiente',
                        ])
                        ->required(),
                    DatePicker::make('generated_at')
                        ->label('Generado en')
                        ->nullable(),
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
                    ->searchable(),
                TextColumn::make('gradingPeriod.name')
                    ->label('Periodo')
                    ->searchable(),
                TextColumn::make('generatedBy.name')
                    ->label('Generado por')
                    ->searchable(),
                TextColumn::make('export_type')
                    ->label('Tipo'),
                TextColumn::make('file_name')
                    ->label('Archivo')
                    ->wrap(),
                TextColumn::make('status')
                    ->label('Estado'),
                TextColumn::make('generated_at')
                    ->label('Generado en')
                    ->dateTime(),
            ])
            ->filters([
                SelectFilter::make('course_section_id')
                    ->label('Seccion')
                    ->relationship('courseSection', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->display_name),
                SelectFilter::make('export_type')
                    ->label('Tipo')
                    ->options([
                        'grades' => 'Calificaciones',
                        'attendance' => 'Asistencia',
                    ]),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'generated' => 'Generado',
                        'failed' => 'Error',
                        'pending' => 'Pendiente',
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
            ]);
    }

    public static function getEagerLoad(): array
    {
        return [
            'courseSection.group',
            'courseSection.subject',
            'gradingPeriod',
            'generatedBy',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBlackboardExports::route('/'),
        ];
    }
}

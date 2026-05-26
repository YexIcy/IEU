<?php

namespace App\Filament\Resources\AcademicPeriods;

use App\Filament\Resources\AcademicPeriods\Pages\ManageAcademicPeriods;
use App\Models\AcademicPeriod;
use App\Models\Subject;
use BackedEnum;
use Filament\Actions\Action;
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
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AcademicPeriodResource extends Resource
{
    protected static ?string $model = AcademicPeriod::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Catalogos';

    protected static ?string $navigationLabel = 'Periodos';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'periodo academico';

    protected static ?string $pluralModelLabel = 'periodos academicos';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del periodo')
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Clave')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(255),
                    DatePicker::make('start_date')
                        ->label('Inicio')
                        ->required(),
                    DatePicker::make('end_date')
                        ->label('Fin')
                        ->required()
                        ->afterOrEqual('start_date'),
                    Toggle::make('is_active')
                        ->label('Activo')
                        ->inline(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('subjects'))
            ->columns([
                TextColumn::make('code')
                    ->label('Clave')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label('Inicio')
                    ->date()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label('Fin')
                    ->date()
                    ->sortable(),
                TextColumn::make('subjects_count')
                    ->label('Materias')
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Estado')
                    ->options([
                        1 => 'Activo',
                        0 => 'Inactivo',
                    ]),
            ])
            ->recordActions([
                Action::make('assignSubjects')
                    ->label('Materias')
                    ->icon('heroicon-o-book-open')
                    ->color('primary')
                    ->modalHeading(fn (AcademicPeriod $record): string => 'Materias de '.$record->name)
                    ->modalDescription('Selecciona las materias que pertenecen a este periodo.')
                    ->modalWidth('3xl')
                    ->fillForm(fn (AcademicPeriod $record): array => [
                        'subject_ids' => $record->subjects()->pluck('subjects.id')->all(),
                    ])
                    ->form([
                        Select::make('subject_ids')
                            ->label('Materias')
                            ->options(fn (): array => Subject::query()
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Subject $subject): array => [
                                    $subject->id => trim(collect([$subject->code, $subject->name])->filter()->implode(' - ')),
                                ])
                                ->all())
                            ->multiple()
                            ->searchable()
                            ->preload(),
                    ])
                    ->action(function (array $data, AcademicPeriod $record): void {
                        $record->subjects()->sync($data['subject_ids'] ?? []);
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('start_date', 'desc');
    }

    public static function getEagerLoad(): array
    {
        return [
            'subjects',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAcademicPeriods::route('/'),
        ];
    }
}

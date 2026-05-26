<?php

namespace App\Filament\Resources\Subjects;

use App\Filament\Resources\Subjects\Pages\ManageSubjects;
use App\Models\Subject;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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

class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|UnitEnum|null $navigationGroup = 'Catalogos';

    protected static ?string $navigationLabel = 'Materias';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'materia';

    protected static ?string $pluralModelLabel = 'materias';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos de la materia')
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
                    TextInput::make('credits')
                        ->label('Creditos')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(20),
                    // TextInput::make('blackboard_code')
                    //     ->label('Clave Blackboard')
                    //     ->maxLength(255)
                    //     ->unique(ignoreRecord: true),
                    Toggle::make('is_active')
                        ->label('Activa')
                        ->inline(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount(['programs', 'courseSections']))
            ->columns([
                TextColumn::make('code')
                    ->label('Clave')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('credits')
                    ->label('Creditos')
                    ->sortable(),
                TextColumn::make('programs_count')
                    ->label('Programas')
                    ->badge()
                    ->sortable(),
                TextColumn::make('course_sections_count')
                    ->label('Secciones')
                    ->badge()
                    ->sortable(),
                // TextColumn::make('blackboard_code')
                //     ->label('Clave Blackboard')
                //     ->searchable(),
                // IconColumn::make('is_active')
                //     ->label('Activa')
                //     ->boolean(),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Estado')
                    ->options([
                        1 => 'Activa',
                        0 => 'Inactiva',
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
            ->defaultSort('name');
    }

    public static function getEagerLoad(): array
    {
        return [
            'programs',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSubjects::route('/'),
        ];
    }
}

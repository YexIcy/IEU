<?php

namespace App\Filament\Resources\Programs;

use App\Filament\Resources\Programs\Pages\ManagePrograms;
use App\Models\Program;
use BackedEnum;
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

class ProgramResource extends Resource
{
    protected static ?string $model = Program::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Catalogos';

    protected static ?string $navigationLabel = 'Programas';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'programa';

    protected static ?string $pluralModelLabel = 'programas';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del programa')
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
                    Select::make('level')
                        ->label('Nivel')
                        ->options([
                            'licenciatura' => 'Licenciatura',
                            'maestria' => 'Maestria',
                            'doctorado' => 'Doctorado',
                            'otro' => 'Otro',
                        ])
                        ->searchable(),
                    Select::make('modality')
                        ->label('Modalidad')
                        ->options([
                            'escolar' => 'Escolar',
                            'presencial' => 'Presencial',
                            'mixta' => 'Mixta',
                            'online' => 'Online',
                        ])
                        ->searchable(),
                    Toggle::make('is_active')
                        ->label('Activo')
                        ->inline(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount(['programSubjects', 'groups']))
            ->columns([
                TextColumn::make('code')
                    ->label('Clave')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('level')
                    ->label('Nivel')
                    ->badge(),
                TextColumn::make('modality')
                    ->label('Modalidad')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'escolar' => 'Escolar',
                        'presencial' => 'Presencial',
                        'mixta' => 'Mixta',
                        'online' => 'Online',
                        default => $state ?: 'Sin definir',
                    }),
                TextColumn::make('program_subjects_count')
                    ->label('Materias plan')
                    ->badge()
                    ->sortable(),
                TextColumn::make('groups_count')
                    ->label('Grupos')
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('level')
                    ->label('Nivel')
                    ->options([
                        'licenciatura' => 'Licenciatura',
                        'maestria' => 'Maestria',
                        'doctorado' => 'Doctorado',
                        'otro' => 'Otro',
                    ]),
                SelectFilter::make('is_active')
                    ->label('Estado')
                    ->options([
                        1 => 'Activo',
                        0 => 'Inactivo',
                    ]),
                SelectFilter::make('modality')
                    ->label('Modalidad')
                    ->options([
                        'escolar' => 'Escolar',
                        'presencial' => 'Presencial',
                        'mixta' => 'Mixta',
                        'online' => 'Online',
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
            'subjects',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePrograms::route('/'),
        ];
    }
}

<?php

namespace App\Filament\Resources\TeacherProfiles;

use App\Filament\Resources\TeacherProfiles\Pages\ManageTeacherProfiles;
use App\Models\TeacherProfile;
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
use UnitEnum;

class TeacherProfileResource extends Resource
{
    protected static ?string $model = TeacherProfile::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|UnitEnum|null $navigationGroup = 'Catalogos';

    protected static ?string $navigationLabel = 'Docentes';

    protected static ?int $navigationSort = 60;

    protected static ?string $recordTitleAttribute = 'user.name';

    protected static ?string $modelLabel = 'perfil docente';

    protected static ?string $pluralModelLabel = 'perfiles docentes';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del docente')
                ->columns(2)
                ->schema([
                    Select::make('user_id')
                        ->label('Usuario')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->unique(ignoreRecord: true),
                    TextInput::make('department')
                        ->label('Departamento')
                        ->maxLength(255),
                    TextInput::make('phone')
                        ->label('Telefono')
                        ->tel(),
                    TextInput::make('blackboard_username')
                        ->label('Usuario Blackboard')
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    Toggle::make('is_active')
                        ->label('Activo')
                        ->inline(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Usuario')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.email')
                    ->label('Correo')
                    ->searchable(),
                TextColumn::make('department')
                    ->label('Departamento')
                    ->searchable(),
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
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('user.name');
    }

    public static function getEagerLoad(): array
    {
        return [
            'user',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTeacherProfiles::route('/'),
        ];
    }
}

<?php

namespace App\Filament\Resources\Students;

use App\Filament\Resources\Students\Pages\ManageStudents;
use App\Imports\StudentsImport;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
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
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|UnitEnum|null $navigationGroup = 'Catalogos';

    protected static ?string $navigationLabel = 'Alumnos';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static ?string $modelLabel = 'alumno';

    protected static ?string $pluralModelLabel = 'alumnos';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identificacion')
                ->columns(2)
                ->schema([
                    TextInput::make('matricula')
                        ->label('Matricula')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('full_name')
                        ->label('Nombre completo')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('institutional_email')
                        ->label('Correo institucional')
                        ->email()
                        ->unique(ignoreRecord: true),
                    // TextInput::make('personal_email')
                    //     ->label('Correo personal')
                    //     ->email(),
                    TextInput::make('phone')
                        ->label('Telefono')
                        ->tel(),
                    // TextInput::make('blackboard_username')
                    //     ->label('Usuario Blackboard')
                    //     ->unique(ignoreRecord: true),
                ]),
            // Section::make('Notificacion')
            //     ->columns(2)
            //     ->schema([
            //         Select::make('notification_channel')
            //             ->label('Canal')
            //             ->options([
            //                 'email' => 'Correo',
            //                 'phone' => 'Telefono',
            //                 'whatsapp' => 'WhatsApp',
            //                 'platform' => 'Plataforma',
            //                 'none' => 'Ninguno',
            //             ])
            //             ->required(),
            //         TextInput::make('notification_target')
            //             ->label('Destino')
            //             ->maxLength(255),
            //         Toggle::make('is_active')
            //             ->label('Activo')
            //             ->inline(false),
            //     ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('matricula')
                    ->label('Matricula')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('full_name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('institutional_email')
                    ->label('Correo institucional')
                    ->searchable(),
                // TextColumn::make('blackboard_username')
                //     ->label('Usuario Blackboard')
                //     ->searchable(),
                // TextColumn::make('notification_channel')
                //     ->label('Canal')
                //     ->badge(),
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
            ]);
        // ->toolbarActions([
        //     Action::make('importStudents')
        //         ->label('Importar desde Blackboard')
        //         ->icon('heroicon-o-arrow-down-tray')
        //         ->color('success')
        //         ->form([
        //             FileUpload::make('file')
        //                 ->label('Archivo CSV/XLSX')
        //                 ->acceptedFileTypes(['text/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
        //                 ->required(),
        //         ])
        //         ->action(function (array $data) {
        //             $file = storage_path('app/public/' . $data['file']);
        //             Excel::import(new StudentsImport(), $file);

        //             \Filament\Notifications\Notification::make()
        //                 ->title('Importacion completada')
        //                 ->body('Los estudiantes han sido importados exitosamente.')
        //                 ->success()
        //                 ->send();
        //         }),
        //     BulkActionGroup::make([
        //         DeleteBulkAction::make(),
        //     ]),
        // ])
        // ->defaultSort('full_name');
    }

    public static function getEagerLoad(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStudents::route('/'),
        ];
    }
}

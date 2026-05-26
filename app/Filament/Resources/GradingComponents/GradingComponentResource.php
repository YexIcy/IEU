<?php

namespace App\Filament\Resources\GradingComponents;

use App\Filament\Resources\GradingComponents\Pages\ManageGradingComponents;
use App\Models\GradingComponent;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GradingComponentResource extends Resource
{
    protected static ?string $model = GradingComponent::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            //
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
            ])
            ->filters([
                //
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
            'gradingPeriod.courseSection.group',
            'gradingPeriod.courseSection.subject',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGradingComponents::route('/'),
        ];
    }
}

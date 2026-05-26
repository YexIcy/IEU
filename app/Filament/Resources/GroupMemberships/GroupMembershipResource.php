<?php

namespace App\Filament\Resources\GroupMemberships;

use App\Filament\Resources\GroupMemberships\Pages\ManageGroupMemberships;
use App\Models\GroupMembership;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GroupMembershipResource extends Resource
{
    protected static ?string $model = GroupMembership::class;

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
            'group.academicPeriod',
            'group.program',
            'student',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGroupMemberships::route('/'),
        ];
    }
}

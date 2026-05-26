<?php

namespace App\Filament\Resources\GroupMemberships\Pages;

use App\Filament\Resources\GroupMemberships\GroupMembershipResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGroupMemberships extends ManageRecords
{
    protected static string $resource = GroupMembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Resources\BlackboardExports\Pages;

use App\Filament\Resources\BlackboardExports\BlackboardExportResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBlackboardExports extends ManageRecords
{
    protected static string $resource = BlackboardExportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

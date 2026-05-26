<?php

namespace App\Filament\Resources\GradingComponents\Pages;

use App\Filament\Resources\GradingComponents\GradingComponentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGradingComponents extends ManageRecords
{
    protected static string $resource = GradingComponentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

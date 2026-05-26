<?php

namespace App\Filament\Resources\GradingPeriods\Pages;

use App\Filament\Resources\GradingPeriods\GradingPeriodResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGradingPeriods extends ManageRecords
{
    protected static string $resource = GradingPeriodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

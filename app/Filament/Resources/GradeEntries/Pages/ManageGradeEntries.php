<?php

namespace App\Filament\Resources\GradeEntries\Pages;

use App\Filament\Resources\GradeEntries\GradeEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGradeEntries extends ManageRecords
{
    protected static string $resource = GradeEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

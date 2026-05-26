<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class AcademicControlCenter extends Widget
{
    protected string $view = 'filament.widgets.academic-control-center';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -1;
}

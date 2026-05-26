<?php

namespace App\Filament\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait RegistersNavigationWhenRecordsExist
{
    public static function shouldRegisterNavigation(): bool
    {
        $model = static::getModel();

        if (! is_a($model, Model::class, true)) {
            return parent::shouldRegisterNavigation();
        }

        $table = app($model)->getTable();

        if (! Schema::hasTable($table)) {
            return false;
        }

        return parent::shouldRegisterNavigation() && $model::query()->exists();
    }
}

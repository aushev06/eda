<?php

namespace App\Filament\Resources\LunchCombos\Pages;

use App\Filament\Resources\LunchCombos\LunchComboResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLunchCombos extends ListRecords
{
    protected static string $resource = LunchComboResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

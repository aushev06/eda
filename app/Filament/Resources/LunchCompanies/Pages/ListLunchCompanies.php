<?php

namespace App\Filament\Resources\LunchCompanies\Pages;

use App\Filament\Resources\LunchCompanies\LunchCompanyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLunchCompanies extends ListRecords
{
    protected static string $resource = LunchCompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

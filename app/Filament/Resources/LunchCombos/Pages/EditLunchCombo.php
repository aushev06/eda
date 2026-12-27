<?php

namespace App\Filament\Resources\LunchCombos\Pages;

use App\Filament\Resources\LunchCombos\LunchComboResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLunchCombo extends EditRecord
{
    protected static string $resource = LunchComboResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

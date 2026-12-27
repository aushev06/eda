<?php

namespace App\Filament\Resources\LunchCombos;

use App\Filament\Resources\LunchCombos\Pages\CreateLunchCombo;
use App\Filament\Resources\LunchCombos\Pages\EditLunchCombo;
use App\Filament\Resources\LunchCombos\Pages\ListLunchCombos;
use App\Filament\Resources\LunchCombos\Schemas\LunchComboForm;
use App\Filament\Resources\LunchCombos\Tables\LunchCombosTable;
use App\Models\LunchCombo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LunchComboResource extends Resource
{
    protected static ?string $model = LunchCombo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Комплекты';

    protected static ?string $modelLabel = 'Комплект';

    protected static ?string $pluralModelLabel = 'Комплекты';

    protected static string|\UnitEnum|null $navigationGroup = 'Обеды';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return LunchComboForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LunchCombosTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLunchCombos::route('/'),
            'create' => CreateLunchCombo::route('/create'),
            'edit' => EditLunchCombo::route('/{record}/edit'),
        ];
    }
}

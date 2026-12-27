<?php

namespace App\Filament\Resources\LunchCompanies;

use App\Filament\Resources\LunchCompanies\Pages\CreateLunchCompany;
use App\Filament\Resources\LunchCompanies\Pages\EditLunchCompany;
use App\Filament\Resources\LunchCompanies\Pages\ListLunchCompanies;
use App\Filament\Resources\LunchCompanies\Schemas\LunchCompanyForm;
use App\Filament\Resources\LunchCompanies\Tables\LunchCompaniesTable;
use App\Models\LunchCompany;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LunchCompanyResource extends Resource
{
    protected static ?string $model = LunchCompany::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Компании';

    protected static ?string $modelLabel = 'Компания';

    protected static ?string $pluralModelLabel = 'Компании';

    protected static string|\UnitEnum|null $navigationGroup = 'Обеды';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return LunchCompanyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LunchCompaniesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLunchCompanies::route('/'),
            'create' => CreateLunchCompany::route('/create'),
            'edit' => EditLunchCompany::route('/{record}/edit'),
        ];
    }
}

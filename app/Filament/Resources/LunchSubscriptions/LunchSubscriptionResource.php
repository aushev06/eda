<?php

namespace App\Filament\Resources\LunchSubscriptions;

use App\Filament\Resources\LunchSubscriptions\Pages\ListLunchSubscriptions;
use App\Filament\Resources\LunchSubscriptions\Tables\LunchSubscriptionsTable;
use App\Models\LunchSubscription;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Read-only: customers manage their subscriptions themselves.
 */
class LunchSubscriptionResource extends Resource
{
    protected static ?string $model = LunchSubscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Подписки';

    protected static ?string $modelLabel = 'Подписка';

    protected static ?string $pluralModelLabel = 'Подписки';

    protected static string|\UnitEnum|null $navigationGroup = 'Обеды';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return LunchSubscriptionsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLunchSubscriptions::route('/'),
        ];
    }
}

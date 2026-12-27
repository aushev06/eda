<?php

namespace App\Filament\Resources\LunchSubscriptions\Tables;

use App\Models\LunchSubscription;
use App\Models\WorkingHour;
use App\Support\LunchCalendar;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LunchSubscriptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('customer.name')
                    ->label('Клиент')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('customer.phone')
                    ->label('Телефон')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('days')
                    ->label('Дни')
                    ->state(fn (LunchSubscription $record) => collect($record->weekdays)
                        ->map(fn ($day) => WorkingHour::DAY_LABELS[(int) $day] ?? $day)
                        ->join(', ')),
                TextColumn::make('slot')
                    ->label('Время')
                    ->formatStateUsing(fn (string $state) => LunchCalendar::slotLabel($state)),
                TextColumn::make('portions')
                    ->label('Порций'),
                TextColumn::make('street')
                    ->label('Адрес'),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->state(fn (LunchSubscription $record) => $record->paused_at ? 'Пауза' : 'Активна')
                    ->color(fn (LunchSubscription $record) => $record->paused_at ? 'gray' : 'success'),
            ]);
    }
}

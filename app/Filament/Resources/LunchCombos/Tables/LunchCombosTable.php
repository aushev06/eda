<?php

namespace App\Filament\Resources\LunchCombos\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LunchCombosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query) => $query->ordered())
            ->columns([
                TextColumn::make('weekday')
                    ->label('День')
                    ->formatStateUsing(fn (int $state) => config('lunch.weekdays')[$state] ?? $state)
                    ->badge(),
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('products.name')
                    ->label('Блюда')
                    ->listWithLineBreaks(),
                TextColumn::make('price')
                    ->label('Цена')
                    ->money('RUB'),
                IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('weekday')
                    ->label('День недели')
                    ->options(config('lunch.weekdays')),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}

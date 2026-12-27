<?php

namespace App\Filament\Resources\LunchCompanies\Tables;

use App\Models\LunchCompany;
use App\Support\LunchCalendar;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LunchCompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('address')
                    ->label('Адрес'),
                TextColumn::make('slot')
                    ->label('Время')
                    ->formatStateUsing(fn (string $state) => LunchCalendar::slotLabel($state)),
                TextColumn::make('members_count')
                    ->label('Сотрудников')
                    ->counts('members')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('invite_token')
                    ->label('Приглашение')
                    ->formatStateUsing(fn () => 'Скопировать ссылку')
                    ->copyable()
                    ->copyableState(fn (LunchCompany $record) => $record->inviteUrl())
                    ->color('primary'),
                IconColumn::make('is_active')
                    ->label('Активна')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}

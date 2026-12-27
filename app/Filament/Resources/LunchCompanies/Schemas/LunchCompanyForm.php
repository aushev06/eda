<?php

namespace App\Filament\Resources\LunchCompanies\Schemas;

use App\Models\LunchCompany;
use App\Rules\Phone as PhoneRule;
use App\Support\Phone;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LunchCompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Компания')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Название')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('manager_phone')
                            ->label('Телефон ответственного')
                            ->tel()
                            ->placeholder('+7 (999) 123-45-67')
                            ->helperText('Войдя с этим номером, он увидит список сотрудников и ссылку-приглашение.')
                            ->rules([new PhoneRule])
                            ->dehydrateStateUsing(fn (?string $state) => Phone::normalize($state)),
                        TextInput::make('address')
                            ->label('Адрес')
                            ->placeholder('пр. Мира 8, 3 этаж')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('instructions')
                            ->label('Инструкции курьеру')
                            ->maxLength(500),
                        CheckboxList::make('weekdays')
                            ->label('Дни доставки')
                            ->options(config('lunch.weekdays'))
                            ->default(array_keys(config('lunch.weekdays')))
                            ->required(),
                        Select::make('slot')
                            ->label('Время доставки')
                            ->options(config('lunch.slots'))
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Активна')
                            ->default(true)
                            ->columnSpanFull(),
                        TextEntry::make('invite_token')
                            ->label('Ссылка-приглашение для сотрудников')
                            ->formatStateUsing(fn (LunchCompany $record) => $record->inviteUrl())
                            ->copyable()
                            ->copyableState(fn (LunchCompany $record) => $record->inviteUrl())
                            ->visibleOn('edit')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}

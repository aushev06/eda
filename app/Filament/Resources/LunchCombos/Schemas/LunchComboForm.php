<?php

namespace App\Filament\Resources\LunchCombos\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LunchComboForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Комплект')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('weekday')
                            ->label('День недели')
                            ->options(config('lunch.weekdays'))
                            ->required(),
                        TextInput::make('name')
                            ->label('Название')
                            ->placeholder('Лагман + свежий салат')
                            ->required()
                            ->maxLength(255),
                        Select::make('products')
                            ->label('Блюда')
                            ->relationship('products', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->required()
                            ->helperText('По ним кухня видит, что готовить. Если блюдо в стоп-листе, комплект нельзя выбрать.')
                            ->columnSpanFull(),
                        TextInput::make('price')
                            ->label('Цена за порцию')
                            ->numeric()
                            ->minValue(0)
                            ->step(1)
                            ->suffix('₽')
                            ->helperText('Доставка входит в эту цену.')
                            ->required(),
                        TextInput::make('sort_order')
                            ->label('Порядок')
                            ->numeric()
                            ->default(0)
                            ->helperText('Первый комплект дня получает клиент, который ничего не выбрал.'),
                        Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}

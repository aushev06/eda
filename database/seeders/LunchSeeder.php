<?php

namespace Database\Seeders;

use App\Models\LunchCombo;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Example lunch menu made of dishes that already exist in the catalogue. A
 * combo costs as much as its dishes; combos with a missing dish are skipped.
 */
class LunchSeeder extends Seeder
{
    /**
     * Weekday => list of [combo name, name prefixes of its dishes].
     */
    protected const MENU = [
        1 => [
            ['Чечевичный суп + плов', ['Суп ( чечевичный', 'Плов ( полный']],
            ['Лагман + свежий салат', ['Лагман ( полная', 'Свежий салат']],
            ['Котлета с пюре + свежий салат', ['Котлета', 'Пюре', 'Свежий салат']],
        ],
        2 => [
            ['Куриный суп + манты', ['Суп ( куриный', 'Манты ( полные']],
            ['Лагман + греческий салат', ['Лагман ( полная', 'Греческий салат']],
            ['Плов + свежий салат', ['Плов ( полный', 'Свежий салат']],
        ],
        3 => [
            ['Грибной суп + котлета с пюре', ['Суп ( грибной', 'Котлета', 'Пюре']],
            ['Чечевичный суп + манты', ['Суп ( чечевичный', 'Манты ( полные']],
            ['Плов + греческий салат', ['Плов ( полный', 'Греческий салат']],
        ],
        4 => [
            ['Лагман + свежий салат', ['Лагман ( полная', 'Свежий салат']],
            ['Куриный суп + котлета с гречкой', ['Суп ( куриный', 'Котлета', 'Гречка']],
            ['Манты + свежий салат', ['Манты ( полные', 'Свежий салат']],
        ],
        5 => [
            ['Чечевичный суп + плов', ['Суп ( чечевичный', 'Плов ( полный']],
            ['Грибной суп + манты', ['Суп ( грибной', 'Манты ( полные']],
            ['Котлета с гречкой + греческий салат', ['Котлета', 'Гречка', 'Греческий салат']],
        ],
    ];

    public function run(): void
    {
        if (LunchCombo::query()->exists()) {
            return;
        }

        foreach (self::MENU as $weekday => $combos) {
            foreach ($combos as $index => [$name, $prefixes]) {
                $products = collect($prefixes)
                    ->map(fn (string $prefix) => Product::query()
                        ->where('is_active', true)
                        ->where('name', 'like', $prefix.'%')
                        ->oldest('id')
                        ->first())
                    ->filter();

                if ($products->count() !== count($prefixes)) {
                    $this->command?->warn("Комплект «{$name}» пропущен: в меню нет нужных блюд.");

                    continue;
                }

                LunchCombo::create([
                    'weekday' => $weekday,
                    'name' => $name,
                    'price' => $products->sum(fn (Product $product) => (float) $product->price),
                    'sort_order' => $index,
                ])->products()->attach($products->pluck('id'));
            }
        }
    }
}

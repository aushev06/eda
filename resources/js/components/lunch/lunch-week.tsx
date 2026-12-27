import { formatRub } from '@/lib/format';
import type { LunchDay } from '@/types/lunch';

type Props = {
    days: LunchDay[];
    cutoff: string;
    /** Employees may leave a day empty, subscribers get the first combo by default. */
    isOptional?: boolean;
    disabled: boolean;
    onSelect: (
        day: LunchDay,
        comboId: number | null,
        isSkipped: boolean,
    ) => void;
};

const dateFormatter = new Intl.DateTimeFormat('ru-RU', {
    day: 'numeric',
    month: 'long',
    timeZone: 'UTC',
});

export function formatLunchDate(date: string): string {
    return dateFormatter.format(new Date(`${date}T00:00:00Z`));
}

function dayNote(day: LunchDay, cutoff: string, isOptional: boolean): string {
    switch (day.state) {
        case 'off':
            return 'Доставки нет';
        case 'paused':
            return 'Пауза';
        case 'skipped':
            return 'Отменено';
        case 'cooking':
            return 'Уже готовим';
        case 'none':
            return 'Обеда не будет';
        case 'open':
            if (day.options.length === 0) {
                return 'Меню ещё не готово';
            }

            return isOptional && day.selected_id === null
                ? `Выберите до ${cutoff}`
                : `Можно менять до ${cutoff}`;
    }
}

export function LunchWeek({
    days,
    cutoff,
    isOptional = false,
    disabled,
    onSelect,
}: Props) {
    return (
        <div className="space-y-3">
            {days.map((day) => (
                <section
                    key={day.date}
                    className={`rounded-2xl border border-stone-200 p-5 ${
                        day.state === 'open' || day.state === 'cooking'
                            ? 'bg-white shadow-sm'
                            : 'bg-stone-100'
                    }`}
                >
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-base font-semibold">
                                {day.is_today ? 'Сегодня' : day.label},{' '}
                                {formatLunchDate(day.date)}
                            </h2>
                            <p
                                className={`text-xs ${day.state === 'cooking' ? 'text-amber-800' : 'text-stone-500'}`}
                            >
                                {dayNote(day, cutoff, isOptional)}
                            </p>
                        </div>

                        {day.state === 'open' && day.selected_id !== null && (
                            <button
                                type="button"
                                disabled={disabled}
                                onClick={() =>
                                    onSelect(
                                        day,
                                        isOptional ? null : day.selected_id,
                                        !isOptional,
                                    )
                                }
                                className="rounded-full px-4 py-2 text-sm text-stone-600 ring-1 ring-stone-300 hover:bg-stone-50 disabled:opacity-50"
                            >
                                Отменить
                            </button>
                        )}
                        {day.state === 'skipped' && (
                            <button
                                type="button"
                                disabled={disabled}
                                onClick={() =>
                                    onSelect(day, day.selected_id, false)
                                }
                                className="rounded-full bg-white px-4 py-2 text-sm text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50 disabled:opacity-50"
                            >
                                Вернуть
                            </button>
                        )}
                    </div>

                    {day.state === 'cooking' && (
                        <p className="mt-3 text-sm font-medium">
                            {day.selected_name}
                        </p>
                    )}

                    {day.state === 'open' && day.options.length > 0 && (
                        <div className="mt-4 grid gap-2 sm:grid-cols-3">
                            {day.options.map((option) => {
                                const isSelected =
                                    option.id === day.selected_id;

                                return (
                                    <button
                                        key={option.id}
                                        type="button"
                                        aria-pressed={isSelected}
                                        disabled={
                                            disabled ||
                                            (!option.in_stock && !isSelected)
                                        }
                                        onClick={() =>
                                            !isSelected &&
                                            onSelect(day, option.id, false)
                                        }
                                        className={`flex flex-col gap-1 rounded-xl border p-3 text-left text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 disabled:opacity-60 ${
                                            isSelected
                                                ? 'border-amber-500 bg-amber-100'
                                                : 'border-stone-200 bg-white hover:border-stone-400'
                                        }`}
                                    >
                                        <span className="font-medium">
                                            {option.name}
                                        </span>
                                        <span className="mt-auto text-stone-600">
                                            {option.in_stock
                                                ? formatRub(option.price)
                                                : 'Нет в наличии'}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    )}
                </section>
            ))}
        </div>
    );
}

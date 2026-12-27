import { useForm, usePage } from '@inertiajs/react';
import { Minus, Plus } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { initialCustomerName } from '@/lib/lunch';
import { store } from '@/routes/account/lunch';

export type LunchAddress = {
    street: string;
    apartment: string | null;
    entrance: string | null;
    floor: string | null;
    intercom: string | null;
    instructions: string | null;
};

export type LunchSubscription = LunchAddress & {
    weekdays: number[];
    slot: string;
    slot_label: string;
    portions: number;
    is_paused: boolean;
};

type Props = {
    subscription: LunchSubscription | null;
    defaultAddress: LunchAddress | null;
    weekdayOptions: Record<string, string>;
    slotOptions: Record<string, string>;
    onDone: () => void;
    onCancel?: () => void;
};

const MAX_PORTIONS = 20;

const INPUT_CLASS =
    'w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm focus:border-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-100';

function pillClass(isActive: boolean): string {
    return `rounded-xl border px-4 py-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 ${
        isActive
            ? 'border-amber-500 bg-amber-100'
            : 'border-stone-200 bg-white hover:border-stone-400'
    }`;
}

export function SubscriptionForm({
    subscription,
    defaultAddress,
    weekdayOptions,
    slotOptions,
    onDone,
    onCancel,
}: Props) {
    const address = subscription ?? defaultAddress;
    const weekdays = Object.entries(weekdayOptions).map(([day, label]) => ({
        day: Number(day),
        label,
    }));

    const { auth } = usePage<{ auth: { customer: { name: string } | null } }>()
        .props;

    const form = useForm({
        name: initialCustomerName(auth.customer),
        weekdays: subscription?.weekdays ?? weekdays.map(({ day }) => day),
        slot: subscription?.slot ?? Object.keys(slotOptions).sort()[0],
        portions: subscription?.portions ?? 1,
        street: address?.street ?? '',
        apartment: address?.apartment ?? '',
        entrance: address?.entrance ?? '',
        floor: address?.floor ?? '',
        intercom: address?.intercom ?? '',
        instructions: address?.instructions ?? '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.submit(store(), { onSuccess: onDone });
    }

    function toggleWeekday(day: number) {
        const next = form.data.weekdays.includes(day)
            ? form.data.weekdays.filter((selected) => selected !== day)
            : [...form.data.weekdays, day].sort();

        form.setData('weekdays', next);
    }

    return (
        <form
            onSubmit={submit}
            className="space-y-6 rounded-2xl border border-stone-200 bg-white p-6 shadow-sm"
        >
            <Group label="Дни доставки" error={form.errors.weekdays}>
                <div className="flex flex-wrap gap-2">
                    {weekdays.map(({ day, label }) => (
                        <button
                            key={day}
                            type="button"
                            aria-pressed={form.data.weekdays.includes(day)}
                            onClick={() => toggleWeekday(day)}
                            className={pillClass(
                                form.data.weekdays.includes(day),
                            )}
                        >
                            {label}
                        </button>
                    ))}
                </div>
            </Group>

            <Group label="Время" error={form.errors.slot}>
                <div className="flex flex-wrap gap-2">
                    {Object.entries(slotOptions).map(([slot, label]) => (
                        <button
                            key={slot}
                            type="button"
                            aria-pressed={form.data.slot === slot}
                            onClick={() => form.setData('slot', slot)}
                            className={pillClass(form.data.slot === slot)}
                        >
                            {label}
                        </button>
                    ))}
                </div>
            </Group>

            <Group label="Порций" error={form.errors.portions}>
                <div className="flex items-center gap-3">
                    <button
                        type="button"
                        aria-label="Меньше порций"
                        disabled={form.data.portions <= 1}
                        onClick={() =>
                            form.setData('portions', form.data.portions - 1)
                        }
                        className="grid size-10 place-items-center rounded-full bg-stone-100 hover:bg-stone-200 disabled:opacity-40"
                    >
                        <Minus className="size-4" />
                    </button>
                    <span
                        className="w-6 text-center text-base font-semibold"
                        aria-live="polite"
                    >
                        {form.data.portions}
                    </span>
                    <button
                        type="button"
                        aria-label="Больше порций"
                        disabled={form.data.portions >= MAX_PORTIONS}
                        onClick={() =>
                            form.setData('portions', form.data.portions + 1)
                        }
                        className="grid size-10 place-items-center rounded-full bg-stone-100 hover:bg-stone-200 disabled:opacity-40"
                    >
                        <Plus className="size-4" />
                    </button>
                </div>
            </Group>

            <div className="space-y-3">
                <Field
                    id="lunch-name"
                    label="Имя"
                    value={form.data.name}
                    onChange={(value) => form.setData('name', value)}
                    error={form.errors.name}
                    required
                />
                <Field
                    id="lunch-street"
                    label="Улица и дом"
                    value={form.data.street}
                    onChange={(value) => form.setData('street', value)}
                    error={form.errors.street}
                    required
                />
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Field
                        id="lunch-apartment"
                        label="Кв. / офис"
                        value={form.data.apartment}
                        onChange={(value) => form.setData('apartment', value)}
                        error={form.errors.apartment}
                    />
                    <Field
                        id="lunch-entrance"
                        label="Подъезд"
                        value={form.data.entrance}
                        onChange={(value) => form.setData('entrance', value)}
                        error={form.errors.entrance}
                    />
                    <Field
                        id="lunch-floor"
                        label="Этаж"
                        value={form.data.floor}
                        onChange={(value) => form.setData('floor', value)}
                        error={form.errors.floor}
                    />
                    <Field
                        id="lunch-intercom"
                        label="Домофон"
                        value={form.data.intercom}
                        onChange={(value) => form.setData('intercom', value)}
                        error={form.errors.intercom}
                    />
                </div>
                <Field
                    id="lunch-instructions"
                    label="Инструкции курьеру"
                    value={form.data.instructions}
                    onChange={(value) => form.setData('instructions', value)}
                    error={form.errors.instructions}
                />
            </div>

            <p className="text-sm text-stone-600">
                Оплата наличными курьеру каждый день, только за этот обед.
            </p>

            <div className="flex flex-wrap gap-2">
                <button
                    type="submit"
                    disabled={
                        form.processing || form.data.weekdays.length === 0
                    }
                    className="rounded-full bg-stone-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-stone-800 disabled:opacity-50"
                >
                    {form.processing
                        ? 'Сохраняем…'
                        : subscription
                          ? 'Сохранить'
                          : 'Оформить подписку'}
                </button>
                {onCancel && (
                    <button
                        type="button"
                        onClick={onCancel}
                        className="rounded-full px-5 py-2.5 text-sm text-stone-600 hover:bg-stone-100"
                    >
                        Не менять
                    </button>
                )}
            </div>
        </form>
    );
}

function Group({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <fieldset>
            <legend className="mb-2 text-sm font-semibold">{label}</legend>
            {children}
            {error && <p className="mt-1 text-xs text-rose-600">{error}</p>}
        </fieldset>
    );
}

function Field({
    id,
    label,
    value,
    onChange,
    error,
    required = false,
}: {
    id: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    required?: boolean;
}) {
    return (
        <div>
            <label
                htmlFor={id}
                className="mb-1.5 block text-xs font-medium text-stone-700"
            >
                {label} {required && <span className="text-rose-600">*</span>}
            </label>
            <input
                id={id}
                type="text"
                value={value}
                required={required}
                onChange={(e) => onChange(e.target.value)}
                className={INPUT_CLASS}
            />
            {error && <p className="mt-1 text-xs text-rose-600">{error}</p>}
        </div>
    );
}

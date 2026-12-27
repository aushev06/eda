import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowRight, Building2 } from 'lucide-react';
import { useState } from 'react';
import { AccountLayout } from '@/components/account/account-layout';
import { LunchWeek } from '@/components/lunch/lunch-week';
import { SubscriptionForm } from '@/components/lunch/subscription-form';
import type {
    LunchAddress,
    LunchSubscription,
} from '@/components/lunch/subscription-form';
import { destroy, pause, select } from '@/routes/account/lunch';
import { show as showCompany } from '@/routes/account/lunch/companies';
import type { LunchDay } from '@/types/lunch';

type Props = {
    subscription: LunchSubscription | null;
    week: LunchDay[];
    companies: { id: number; name: string }[];
    default_address: LunchAddress | null;
    weekday_options: Record<string, string>;
    slot_options: Record<string, string>;
    cutoff: string;
};

const SECONDARY_BUTTON =
    'rounded-full bg-white px-4 py-2 text-sm text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50 disabled:opacity-50';

export default function AccountLunch({
    subscription,
    week,
    companies,
    default_address,
    weekday_options,
    slot_options,
    cutoff,
}: Props) {
    const [isEditing, setIsEditing] = useState(false);
    const [isCancelling, setIsCancelling] = useState(false);
    const [isBusy, setIsBusy] = useState(false);
    const { errors } = usePage().props;

    const visitOptions = {
        preserveScroll: true,
        onStart: () => setIsBusy(true),
        onFinish: () => setIsBusy(false),
    };

    function selectLunch(
        day: LunchDay,
        comboId: number | null,
        isSkipped: boolean,
    ) {
        router.put(
            select.url(day.date),
            { combo_id: comboId, is_skipped: isSkipped },
            visitOptions,
        );
    }

    function cancelSubscription() {
        router.delete(destroy.url(), {
            ...visitOptions,
            onSuccess: () => setIsCancelling(false),
        });
    }

    return (
        <>
            <Head title="Обеды" />
            <AccountLayout title="Обеды" active="lunch">
                <div className="space-y-4">
                    {companies.map((company) => (
                        <Link
                            key={company.id}
                            href={showCompany(company.id)}
                            className="flex items-center justify-between gap-3 rounded-2xl bg-amber-400 p-5 hover:bg-amber-300"
                        >
                            <span className="flex items-center gap-3 font-semibold">
                                <Building2 className="size-5" />
                                Обеды в «{company.name}»
                            </span>
                            <ArrowRight className="size-5" />
                        </Link>
                    ))}

                    {!subscription || isEditing ? (
                        <>
                            <p className="text-sm text-stone-600">
                                Выберите дни и время один раз. Комплект можно
                                менять, а любой день отменить до {cutoff}.
                            </p>
                            <SubscriptionForm
                                subscription={subscription}
                                defaultAddress={default_address}
                                weekdayOptions={weekday_options}
                                slotOptions={slot_options}
                                onDone={() => setIsEditing(false)}
                                onCancel={
                                    subscription
                                        ? () => setIsEditing(false)
                                        : undefined
                                }
                            />
                        </>
                    ) : (
                        <>
                            <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                                <div className="text-sm">
                                    <p className="font-semibold">
                                        {subscription.slot_label},{' '}
                                        {subscription.street}
                                        {subscription.apartment &&
                                            `, ${subscription.apartment}`}
                                    </p>
                                    <p className="text-stone-500">
                                        Порций: {subscription.portions}. Оплата
                                        наличными курьеру.
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        disabled={isBusy}
                                        onClick={() =>
                                            router.patch(
                                                pause.url(),
                                                {},
                                                visitOptions,
                                            )
                                        }
                                        className={SECONDARY_BUTTON}
                                    >
                                        {subscription.is_paused
                                            ? 'Снять с паузы'
                                            : 'Поставить на паузу'}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setIsEditing(true)}
                                        className={SECONDARY_BUTTON}
                                    >
                                        Изменить
                                    </button>
                                </div>
                            </div>

                            {errors.lunch && (
                                <p
                                    role="alert"
                                    className="rounded-xl bg-rose-50 px-4 py-2.5 text-sm text-rose-700"
                                >
                                    {errors.lunch}
                                </p>
                            )}

                            <LunchWeek
                                days={week}
                                cutoff={cutoff}
                                disabled={isBusy}
                                onSelect={selectLunch}
                            />

                            {isCancelling ? (
                                <div className="flex flex-wrap items-center gap-2 text-sm">
                                    <span>Отменить подписку совсем?</span>
                                    <button
                                        type="button"
                                        disabled={isBusy}
                                        onClick={cancelSubscription}
                                        className="rounded-full bg-rose-600 px-4 py-2 font-medium text-white hover:bg-rose-700 disabled:opacity-50"
                                    >
                                        Да, отменить
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setIsCancelling(false)}
                                        className={SECONDARY_BUTTON}
                                    >
                                        Оставить
                                    </button>
                                </div>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => setIsCancelling(true)}
                                    className="text-sm text-stone-500 underline hover:text-stone-800"
                                >
                                    Отменить подписку
                                </button>
                            )}
                        </>
                    )}
                </div>
            </AccountLayout>
        </>
    );
}

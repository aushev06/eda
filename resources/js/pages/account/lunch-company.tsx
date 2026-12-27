import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { AccountLayout } from '@/components/account/account-layout';
import { LunchWeek } from '@/components/lunch/lunch-week';
import { formatRub } from '@/lib/format';
import { remind, select } from '@/routes/account/lunch/companies';
import type { LunchDay } from '@/types/lunch';

type BoardMember = {
    id: number;
    name: string;
    phone: string;
    combo: string | null;
    price: number | null;
    is_reminded: boolean;
};

type Props = {
    company: {
        id: number;
        name: string;
        address: string;
        slot: string;
        invite_url: string | null;
    };
    week: LunchDay[];
    board: {
        label: string;
        is_today: boolean;
        is_locked: boolean;
        members: BoardMember[];
    } | null;
    cutoff: string;
};

export default function AccountLunchCompany({
    company,
    week,
    board,
    cutoff,
}: Props) {
    const [isBusy, setIsBusy] = useState(false);
    const [isCopied, setIsCopied] = useState(false);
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
            select.url({ company: company.id, date: day.date }),
            { combo_id: comboId, is_skipped: isSkipped },
            visitOptions,
        );
    }

    function copyInvite(url: string) {
        navigator.clipboard?.writeText(url).then(
            () => setIsCopied(true),
            () => setIsCopied(false),
        );
    }

    return (
        <>
            <Head title={`Обеды в «${company.name}»`} />
            <AccountLayout title={`Обеды в «${company.name}»`} active="lunch">
                <div className="space-y-6">
                    <p className="text-sm text-stone-600">
                        {company.slot}, {company.address}. Каждый платит за себя
                        наличными курьеру.
                    </p>

                    {company.invite_url && (
                        <section className="rounded-2xl bg-amber-400 p-5">
                            <h2 className="font-semibold">
                                Пригласить сотрудника
                            </h2>
                            <p className="mt-1 text-sm">
                                Отправьте ссылку. Сотрудник войдёт по номеру
                                телефона и сам выберет обед.
                            </p>
                            <div className="mt-3 flex flex-wrap gap-2">
                                <input
                                    readOnly
                                    aria-label="Ссылка-приглашение"
                                    value={company.invite_url}
                                    onFocus={(e) => e.target.select()}
                                    className="min-w-0 flex-1 basis-60 rounded-xl bg-white px-3 py-2.5 text-sm"
                                />
                                <button
                                    type="button"
                                    onClick={() =>
                                        copyInvite(company.invite_url!)
                                    }
                                    className="rounded-full bg-stone-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-stone-800"
                                >
                                    {isCopied ? 'Скопировано' : 'Скопировать'}
                                </button>
                            </div>
                        </section>
                    )}

                    {week.length > 0 && (
                        <section className="space-y-3">
                            <h2 className="text-lg font-semibold">Мой обед</h2>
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
                                isOptional
                                disabled={isBusy}
                                onSelect={selectLunch}
                            />
                        </section>
                    )}

                    {board && (
                        <section className="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                            <h2 className="text-lg font-semibold">
                                Сотрудники,{' '}
                                {board.is_today
                                    ? 'сегодня'
                                    : board.label.toLowerCase()}
                            </h2>
                            <p className="text-sm text-stone-500">
                                Выбрали{' '}
                                {
                                    board.members.filter(
                                        (member) => member.combo,
                                    ).length
                                }{' '}
                                из {board.members.length}.{' '}
                                {board.is_locked
                                    ? 'Приём закрыт.'
                                    : `Приём до ${cutoff}.`}
                            </p>
                            <ul className="mt-3 divide-y divide-stone-100">
                                {board.members.map((member) => (
                                    <li
                                        key={member.id}
                                        className="flex flex-wrap items-center gap-x-4 gap-y-1 py-3 text-sm"
                                    >
                                        <div className="w-40">
                                            <p className="font-medium">
                                                {member.name}
                                            </p>
                                            <p className="text-xs text-stone-500">
                                                {member.phone}
                                            </p>
                                        </div>
                                        <span
                                            className={`flex-1 ${member.combo ? '' : 'text-rose-700'}`}
                                        >
                                            {member.combo ??
                                                (board.is_locked
                                                    ? 'Без обеда'
                                                    : 'Ещё не выбрано')}
                                        </span>
                                        {member.price !== null && (
                                            <span className="font-medium">
                                                {formatRub(member.price)}
                                            </span>
                                        )}
                                        {!member.combo && !board.is_locked && (
                                            <button
                                                type="button"
                                                disabled={
                                                    isBusy || member.is_reminded
                                                }
                                                onClick={() =>
                                                    router.post(
                                                        remind.url({
                                                            company: company.id,
                                                            member: member.id,
                                                        }),
                                                        {},
                                                        visitOptions,
                                                    )
                                                }
                                                className="rounded-full px-4 py-2 text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50 disabled:opacity-50"
                                            >
                                                {member.is_reminded
                                                    ? 'Отправлено'
                                                    : 'Напомнить'}
                                            </button>
                                        )}
                                    </li>
                                ))}
                                {board.members.length === 0 && (
                                    <li className="py-3 text-sm text-stone-500">
                                        Пока никто не присоединился.
                                    </li>
                                )}
                            </ul>
                        </section>
                    )}
                </div>
            </AccountLayout>
        </>
    );
}

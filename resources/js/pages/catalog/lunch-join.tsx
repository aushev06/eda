import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Building2 } from 'lucide-react';
import { initialCustomerName } from '@/lib/lunch';
import { join } from '@/routes/account/lunch/companies';

type Props = {
    company: {
        name: string;
        address: string;
        slot: string;
        invite_token: string;
    };
    cutoff: string;
};

export default function LunchJoin({ company, cutoff }: Props) {
    const { auth } = usePage<{ auth: { customer: { name: string } | null } }>()
        .props;
    const form = useForm({ name: initialCustomerName(auth.customer) });

    return (
        <>
            <Head title={`Обеды в «${company.name}»`} />
            <main className="grid min-h-screen place-items-center bg-stone-50 px-4 text-stone-900">
                <div className="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-8 shadow-sm">
                    <div className="mb-6 grid size-12 place-items-center rounded-xl bg-amber-400">
                        <Building2 className="size-6" />
                    </div>
                    <h1 className="text-2xl font-semibold">
                        Обеды в «{company.name}»
                    </h1>
                    <p className="mt-2 text-sm text-stone-600">
                        {company.slot}, {company.address}
                    </p>
                    <p className="mt-2 text-sm text-stone-600">
                        Выбирайте комплект на каждый день до {cutoff}. Вы
                        платите только за свой обед, наличными курьеру.
                    </p>

                    {auth.customer ? (
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.submit(join(company.invite_token));
                            }}
                            className="mt-6 space-y-3"
                        >
                            <div>
                                <label
                                    htmlFor="lunch-name"
                                    className="mb-1.5 block text-xs font-medium text-stone-700"
                                >
                                    Имя и фамилия, чтобы подписать ваш обед
                                </label>
                                <input
                                    id="lunch-name"
                                    type="text"
                                    required
                                    value={form.data.name}
                                    onChange={(e) =>
                                        form.setData('name', e.target.value)
                                    }
                                    className="w-full rounded-xl border border-stone-200 px-3 py-2.5 text-sm focus:border-amber-400 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                />
                                {form.errors.name && (
                                    <p className="mt-1 text-xs text-rose-600">
                                        {form.errors.name}
                                    </p>
                                )}
                            </div>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="w-full rounded-full bg-stone-900 px-5 py-3 text-sm font-semibold text-white hover:bg-stone-800 disabled:opacity-50"
                            >
                                Присоединиться
                            </button>
                        </form>
                    ) : (
                        <Link
                            href="/account/login"
                            className="mt-6 block w-full rounded-full bg-stone-900 px-5 py-3 text-center text-sm font-semibold text-white hover:bg-stone-800"
                        >
                            Войти и присоединиться
                        </Link>
                    )}
                </div>
            </main>
        </>
    );
}

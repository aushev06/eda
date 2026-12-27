import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { ProductPlaceholder } from '@/components/catalog/product-placeholder';
import { formatLunchDate } from '@/components/lunch/lunch-week';
import { formatRub } from '@/lib/format';
import { index as accountLunch } from '@/routes/account/lunch';
import type { LunchMenuDay } from '@/types/lunch';

type Props = {
    establishment: { name: string; phone: string | null };
    menu: LunchMenuDay[];
    cutoff: string;
};

export default function LunchInfo({ establishment, menu, cutoff }: Props) {
    const days = menu.filter((day) => day.options.length > 0);

    return (
        <>
            <Head title="Обеды с доставкой" />
            <div className="min-h-screen bg-stone-50 text-stone-900">
                <header className="border-b border-stone-200 bg-white">
                    <div className="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-4 sm:px-6">
                        <Link
                            href="/"
                            className="inline-flex items-center gap-2 text-sm text-stone-600 hover:text-stone-900"
                        >
                            <ArrowLeft className="size-4" />К меню
                        </Link>
                        <span className="text-base font-semibold">
                            {establishment.name}
                        </span>
                    </div>
                </header>

                <main className="mx-auto max-w-5xl space-y-10 px-4 py-8 sm:px-6">
                    <section className="rounded-3xl bg-amber-400 p-8 sm:p-12">
                        <h1 className="text-3xl font-bold tracking-tight sm:text-5xl">
                            Обед приедет сам
                        </h1>
                        <p className="mt-3 max-w-xl">
                            Выберите дни и время один раз. Комплект можно
                            менять, а любой день отменить до {cutoff}. Оплата
                            наличными курьеру, только за сегодняшний обед.
                        </p>
                        <Link
                            href={accountLunch()}
                            className="mt-6 inline-flex rounded-full bg-stone-900 px-6 py-3 text-sm font-semibold text-white hover:bg-stone-800"
                        >
                            Оформить подписку
                        </Link>
                    </section>

                    <section className="space-y-8">
                        {days.length === 0 && (
                            <p className="text-stone-600">
                                Меню обедов скоро появится.
                            </p>
                        )}
                        {days.map((day) => (
                            <div key={day.date}>
                                <h2 className="mb-3 text-xl font-bold">
                                    {day.label}, {formatLunchDate(day.date)}
                                </h2>
                                <div className="grid gap-4 sm:grid-cols-3">
                                    {day.options.map((option) => (
                                        <article
                                            key={option.id}
                                            className="overflow-hidden rounded-2xl border border-stone-200 bg-white"
                                        >
                                            <div className="flex h-32">
                                                {option.image_urls.length >
                                                0 ? (
                                                    option.image_urls.map(
                                                        (url) => (
                                                            <img
                                                                key={url}
                                                                src={url}
                                                                alt=""
                                                                loading="lazy"
                                                                className="h-full min-w-0 flex-1 object-cover"
                                                            />
                                                        ),
                                                    )
                                                ) : (
                                                    <ProductPlaceholder
                                                        name={option.name}
                                                        className="size-full"
                                                    />
                                                )}
                                            </div>
                                            <div className="p-4">
                                                <h3 className="text-sm font-semibold">
                                                    {option.name}
                                                </h3>
                                                <p className="mt-1 font-bold">
                                                    {option.in_stock
                                                        ? formatRub(
                                                              option.price,
                                                          )
                                                        : 'Нет в наличии'}
                                                </p>
                                            </div>
                                        </article>
                                    ))}
                                </div>
                            </div>
                        ))}
                    </section>

                    <section className="rounded-2xl border border-stone-200 bg-white p-6">
                        <h2 className="text-xl font-bold">
                            Обеды для компании
                        </h2>
                        <p className="mt-2 max-w-2xl text-stone-600">
                            Одна доставка в офис. Каждый сотрудник сам выбирает
                            комплект и платит за себя.
                            {establishment.phone && (
                                <>
                                    {' '}
                                    Чтобы подключить компанию, позвоните:{' '}
                                    <a
                                        href={`tel:${establishment.phone}`}
                                        className="font-medium text-stone-900 underline"
                                    >
                                        {establishment.phone}
                                    </a>
                                </>
                            )}
                        </p>
                    </section>
                </main>
            </div>
        </>
    );
}

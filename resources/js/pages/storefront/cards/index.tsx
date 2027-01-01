import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useT } from '@/lib/i18n';
type Card = {
    id: number;
    name: string;
    slug: string;
    card_type: string;
    attribute: string | null;
    level: number | null;
    image_path: string | null;
    archetype: string | null;
};
export default function CardsIndex({
    cards,
    filters,
    meta,
}: {
    cards: {
        data: Card[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    filters: Record<string, string>;
    meta: { title: string; description: string };
}) {
    const t = useT();
    const [q, setQ] = useState(filters.q ?? '');
    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get('/cards', { q }, { preserveState: true });
    };
    return (
        <StorefrontLayout>
            <Head title={t('public.cards')}>
                <meta name="description" content={meta.description} />
                <link rel="canonical" href={window.location.href} />
            </Head>
            <main className="mx-auto max-w-7xl px-4 py-9 sm:px-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="text-sm text-muted-foreground">
                            {t('public.explore_database')}
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold">
                            {t('public.cards')}
                        </h1>
                    </div>
                    <form onSubmit={submit} className="flex gap-2">
                        <label htmlFor="card-search" className="sr-only">
                            {t('public.search_cards')}
                        </label>
                        <input
                            id="card-search"
                            value={q}
                            onChange={(event) => setQ(event.target.value)}
                            placeholder={t('public.search_card_names')}
                            className="rounded-lg border bg-background px-3 py-2"
                        />
                        <button className="rounded-lg bg-primary px-4 py-2 text-sm text-primary-foreground">
                            {t('public.search')}
                        </button>
                    </form>
                </div>
                <p className="mt-3 text-sm text-muted-foreground">
                    {t('public.cards_count', { count: cards.total })}
                </p>
                {cards.data.length ? (
                    <div className="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                        {cards.data.map((card) => (
                            <Link
                                key={card.id}
                                href={`/cards/${card.slug}`}
                                className="group overflow-hidden rounded-2xl border bg-card transition hover:-translate-y-0.5 hover:shadow-lg"
                            >
                                {card.image_path ? (
                                    <img
                                        src={`/storage/${card.image_path}`}
                                        alt={card.name}
                                        className="aspect-[3/4] w-full object-cover"
                                    />
                                ) : (
                                    <div className="flex aspect-[3/4] items-center justify-center bg-muted px-3 text-center text-sm text-muted-foreground">
                                        {card.name}
                                    </div>
                                )}
                                <div className="p-3">
                                    <p className="line-clamp-2 text-sm font-medium group-hover:text-primary">
                                        {card.name}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {card.card_type.replaceAll('_', ' ')}
                                        {card.archetype
                                            ? ` · ${card.archetype}`
                                            : ''}
                                    </p>
                                </div>
                            </Link>
                        ))}
                    </div>
                ) : (
                    <p className="mt-8 rounded-xl border border-dashed p-10 text-center text-muted-foreground">
                        {t('public.no_cards')}
                    </p>
                )}
                <nav
                    className="mt-8 flex flex-wrap justify-center gap-2"
                    aria-label={t('catalog.card_pages')}
                >
                    {cards.links.map((link, index) =>
                        link.url ? (
                            <Link
                                key={index}
                                href={link.url}
                                className={`rounded-lg border px-3 py-2 text-sm ${link.active ? 'bg-primary text-primary-foreground' : ''}`}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ) : null,
                    )}
                </nav>
            </main>
        </StorefrontLayout>
    );
}

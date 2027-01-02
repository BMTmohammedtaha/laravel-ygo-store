import { Head, Link } from '@inertiajs/react';
import Pagination from '@/components/store/pagination';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useT } from '@/lib/i18n';
type Set = {
    id: number;
    name: string;
    slug: string;
    code: string;
    release_date: string | null;
    image_path: string | null;
    cards_count: number;
};
export default function CardSetsIndex({
    sets,
    availableOnly,
    meta,
}: {
    sets: {
        data: Set[];
        links: { url: string | null; label: string; active: boolean }[];
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };
    availableOnly: boolean;
    meta: { title: string; description: string };
}) {
    const t = useT();
    return (
        <StorefrontLayout>
            <Head title={t('public.card_sets')}>
                <meta name="description" content={meta.description} />
            </Head>
            <main className="mx-auto max-w-7xl px-4 py-10 sm:px-6">
                <h1 className="text-3xl font-semibold">
                    {t('public.card_sets')}
                </h1>
                <p className="mt-2 text-muted-foreground">
                    {t('public.release_info')}
                </p>
                <div className="mt-5 inline-flex rounded-lg border bg-muted/40 p-1" aria-label={t('public.card_sets')}>
                    <Link
                        href="/card-sets"
                        aria-current={!availableOnly ? 'page' : undefined}
                        className={`rounded-md px-4 py-2 text-sm font-medium transition ${!availableOnly ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'}`}
                    >
                        {t('public.all')}
                    </Link>
                    <Link
                        href="/card-sets?available=1"
                        aria-current={availableOnly ? 'page' : undefined}
                        className={`rounded-md px-4 py-2 text-sm font-medium transition ${availableOnly ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'}`}
                    >
                        {t('public.available')}
                    </Link>
                </div>
                <div className="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
                    {sets.data.map((set) => (
                        <Link
                            key={set.id}
                            href={`/advanced-search?card_set=${set.id}`}
                            className="group overflow-hidden rounded-2xl border bg-card transition hover:-translate-y-0.5 hover:shadow-lg"
                        >
                            {set.image_path ? (
                                <img
                                    src={`/storage/${set.image_path}`}
                                    alt={set.name}
                                    loading="lazy"
                                    decoding="async"
                                    className="block aspect-[4/3] w-full bg-gradient-to-br from-muted/70 to-muted/20 p-5 object-contain sm:p-6"
                                />
                            ) : (
                                <img
                                    src={`/storage/icons/box.png`}
                                    alt={set.name}
                                    loading="lazy"
                                    decoding="async"
                                    className="block aspect-[4/3] w-full bg-gradient-to-br from-muted/70 to-muted/20 p-5 object-contain sm:p-6"
                                />
                            )}
                            <div className="p-5">
                                <p className="text-xs font-semibold tracking-widest text-primary uppercase">
                                    {set.code}
                                </p>
                                <h2 className="mt-2 text-lg font-semibold group-hover:text-primary">
                                    {set.name}
                                </h2>
                                <p className="mt-2 text-sm text-muted-foreground">
                                    {t('public.cards_count', {
                                        count: set.cards_count,
                                    })}
                                    {set.release_date
                                        ? ` · ${t('public.release_date', { date: new Date(set.release_date).toLocaleDateString() })}`
                                        : ''}
                                </p>
                            </div>
                        </Link>
                    ))}
                </div>
                <Pagination paginator={sets} className="mt-6" />
                {sets.data.length === 0 && (
                    <p className="mt-8 rounded-xl border border-dashed p-10 text-center text-muted-foreground">
                        {t('public.no_active_sets')}
                    </p>
                )}
            </main>
        </StorefrontLayout>
    );
}

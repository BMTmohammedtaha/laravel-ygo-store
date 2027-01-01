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
                <div className="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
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
                                    className="block h-[150px] w-full object-contain p-3"
                                />
                            ) : (
                                <div className="flex aspect-[16/8] items-center justify-center bg-gradient-to-br from-muted to-muted/20 text-lg font-semibold">
                                    {set.code}
                                </div>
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

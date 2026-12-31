import { Head, Link } from '@inertiajs/react';
import StorefrontLayout from '@/layouts/storefront-layout';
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
    };
    meta: { title: string; description: string };
}) {
    return (
        <StorefrontLayout>
            <Head title={meta.title}>
                <meta name="description" content={meta.description} />
            </Head>
            <main className="mx-auto max-w-7xl px-4 py-10 sm:px-6">
                <h1 className="text-3xl font-semibold">Card sets</h1>
                <p className="mt-2 text-muted-foreground">
                    Explore releases and see cards from each set.
                </p>
                <div className="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
                                    className="aspect-[16/8] w-full object-cover"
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
                                    {set.cards_count} cards
                                    {set.release_date
                                        ? ` · Released ${new Date(set.release_date).toLocaleDateString()}`
                                        : ''}
                                </p>
                            </div>
                        </Link>
                    ))}
                </div>
                {sets.data.length === 0 && (
                    <p className="mt-8 rounded-xl border border-dashed p-10 text-center text-muted-foreground">
                        No active sets are available.
                    </p>
                )}
            </main>
        </StorefrontLayout>
    );
}

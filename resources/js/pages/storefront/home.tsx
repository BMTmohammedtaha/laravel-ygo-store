import { Head, Link } from '@inertiajs/react';
import AddToCartButton from '@/components/store/add-to-cart-button';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatAmount } from '@/lib/format';
import { useT } from '@/lib/i18n';

type Item = {
    id: number | string;
    name: string;
    url?: string;
    image_path?: string | null;
    price_cents?: number;
    stock_quantity?: number;
    is_purchasable?: boolean;
    availability?: string;
    code?: string;
    count?: number;
    slug?: string;
};
type Section = {
    id: number | string;
    type: string;
    title: string | null;
    subtitle: string | null;
    items: Item[];
};
type Banner = {
    title: string | null;
    subtitle: string | null;
    image_path: string;
    link_url: string | null;
    link_label: string | null;
};

export default function Home({
    banners,
    sections,
    meta,
}: {
    banners: Banner[];
    sections: Section[];
    meta: { title: string; description: string };
}) {
    const t = useT();
    return (
        <StorefrontLayout>
            <Head title={meta.title}>
                <meta name="description" content={meta.description} />
                <meta property="og:title" content={meta.title} />
                <meta property="og:description" content={meta.description} />
            </Head>
            <main>
                {banners.length > 0 ? (
                    <section className="relative isolate overflow-hidden border-b">
                        <img
                            src={`/storage/${banners[0].image_path}`}
                            alt=""
                            className="absolute inset-0 -z-10 h-full w-full object-cover"
                        />
                        <div className="absolute inset-0 -z-10 bg-gradient-to-r from-black/80 via-black/55 to-black/10" />
                        <div className="mx-auto flex min-h-[360px] max-w-7xl items-end px-5 py-14 sm:min-h-[480px] sm:px-8">
                            <div className="max-w-2xl text-white">
                                <p className="mb-3 text-sm font-semibold tracking-[0.2em] text-white/70 uppercase">
                                    {t('home.duel_ready')}
                                </p>
                                <h1 className="text-4xl font-bold tracking-tight sm:text-6xl">
                                    {banners[0].title || t('home.find_card')}
                                </h1>
                                {banners[0].subtitle && (
                                    <p className="mt-4 max-w-xl text-lg text-white/80">
                                        {banners[0].subtitle}
                                    </p>
                                )}
                                {banners[0].link_url && (
                                    <a
                                        href={banners[0].link_url}
                                        className="mt-7 inline-flex rounded-full bg-white px-6 py-3 text-sm font-semibold text-black"
                                    >
                                        {banners[0].link_label ||
                                            t('home.explore_sets')}
                                    </a>
                                )}
                            </div>
                        </div>
                    </section>
                ) : (
                    <section className="border-b bg-gradient-to-br from-violet-950 via-indigo-900 to-slate-950 text-white">
                        <div className="mx-auto grid max-w-7xl gap-8 px-5 py-16 sm:px-8 lg:grid-cols-[1.2fr_0.8fr] lg:items-center lg:py-24">
                            <div>
                                <p className="text-sm font-semibold tracking-[0.2em] text-violet-200 uppercase">
                                    {t('home.duel_starts')}
                                </p>
                                <h1 className="mt-4 max-w-2xl text-4xl font-bold tracking-tight sm:text-6xl">
                                    {t('home.hero_title')}
                                </h1>
                                <p className="mt-5 max-w-xl text-lg text-white/75">
                                    {t('home.hero_description')}
                                </p>
                                <div className="mt-8 flex flex-wrap gap-3">
                                    <Link
                                        href="/products"
                                        className="rounded-full bg-white px-6 py-3 text-sm font-semibold text-slate-950"
                                    >
                                        {t('home.browse_collection')}
                                    </Link>
                                    <Link
                                        href="/card-sets"
                                        className="rounded-full border border-white/30 px-6 py-3 text-sm font-semibold"
                                    >
                                        {t('home.explore_sets')}
                                    </Link>
                                </div>
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="aspect-[4/5] rounded-3xl border border-white/10 bg-[radial-gradient(circle_at_30%_25%,#f8dc84,transparent_32%),linear-gradient(145deg,#5731a4,#16152e)] shadow-2xl" />
                                <div className="mt-10 aspect-[4/5] rounded-3xl border border-white/10 bg-[radial-gradient(circle_at_70%_30%,#ff6e8c,transparent_28%),linear-gradient(145deg,#234f8c,#11192b)] shadow-2xl" />
                            </div>
                        </div>
                    </section>
                )}
                {banners.length > 1 && (
                    <section className="mx-auto grid max-w-7xl gap-3 px-4 pt-5 sm:grid-cols-2 sm:px-6">
                        {banners.slice(1).map((banner, index) => (
                            <a
                                key={`${banner.image_path}-${index}`}
                                href={banner.link_url || '/products'}
                                className="group relative min-h-36 overflow-hidden rounded-2xl bg-slate-900 text-white"
                            >
                                <img
                                    src={`/storage/${banner.image_path}`}
                                    alt=""
                                    className="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                />
                                <span className="absolute inset-0 bg-gradient-to-r from-black/75 to-transparent" />
                                <span className="relative block max-w-md p-5">
                                    <span className="text-lg font-semibold">
                                        {banner.title}
                                    </span>
                                    {banner.subtitle && (
                                        <span className="mt-1 block text-sm text-white/75">
                                            {banner.subtitle}
                                        </span>
                                    )}
                                </span>
                            </a>
                        ))}
                    </section>
                )}
                <div className="mx-auto max-w-7xl space-y-16 px-4 py-12 sm:px-6 lg:py-16">
                    {sections.map((section) => (
                        <section key={section.id}>
                            <div className="mb-6 flex items-end justify-between gap-4">
                                <div>
                                    <h2 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                                        {section.title ||
                                            titleFor(section.type, t)}
                                    </h2>
                                    {section.subtitle && (
                                        <p className="mt-2 text-muted-foreground">
                                            {section.subtitle}
                                        </p>
                                    )}
                                </div>
                                <Link
                                    href={
                                        section.type === 'popular_cards'
                                            ? '/cards'
                                            : section.type === 'featured_sets'
                                              ? '/card-sets'
                                              : '/products'
                                    }
                                    className="shrink-0 text-sm font-medium text-primary hover:underline"
                                >
                                    {t('home.view_all')}
                                </Link>
                            </div>
                            {section.items.length === 0 ? (
                                <p className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                                    {t('home.no_items_yet')}
                                </p>
                            ) : section.type === 'category_nav' ? (
                                <div className="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
                                    {section.items.map((item) => (
                                        <Link
                                            key={item.id}
                                            href={item.url || '/products'}
                                            className="group overflow-hidden rounded-2xl border bg-card transition hover:-translate-y-0.5 hover:shadow-lg"
                                        >
                                            {item.image_path ? (
                                                <img
                                                    src={`/storage/${item.image_path}`}
                                                    alt=""
                                                    className="aspect-[4/3] w-full object-cover"
                                                />
                                            ) : (
                                                <div className="aspect-[4/3] bg-gradient-to-br from-muted to-muted/30" />
                                            )}
                                            <div className="p-4">
                                                <p className="font-medium group-hover:text-primary">
                                                    {item.name}
                                                </p>
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    {t('public.items_count', {
                                                        count: item.count ?? 0,
                                                    })}
                                                </p>
                                            </div>
                                        </Link>
                                    ))}
                                </div>
                            ) : (
                                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                                    {section.items.map((item) => (
                                        <article
                                            key={item.id}
                                            className="group overflow-hidden rounded-2xl border bg-card transition hover:-translate-y-0.5 hover:shadow-lg"
                                        >
                                            <Link
                                                href={
                                                    item.url ||
                                                    `/products/${item.id}`
                                                }
                                                className="block"
                                            >
                                                {item.image_path ? (
                                                    <img
                                                        src={`/storage/${item.image_path}`}
                                                        alt={item.name}
                                                        loading="lazy"
                                                        decoding="async"
                                                        className={`w-full bg-muted ${['popular_cards', 'new_arrivals'].includes(section.type) ? 'aspect-[3/4] object-contain' : section.type === 'featured_sets' ? 'aspect-[4/3] bg-gradient-to-br from-muted/70 to-muted/20 p-4 object-contain sm:p-5' : 'aspect-square object-cover'}`}
                                                    />
                                                ) : (
                                                    <div className="flex aspect-square items-center justify-center bg-gradient-to-br from-muted to-muted/30 text-xs text-muted-foreground">
                                                        {t('home.image_coming')}
                                                    </div>
                                                )}
                                                <div className="p-3 sm:p-4">
                                                    <p className="line-clamp-2 min-h-10 text-sm font-medium group-hover:text-primary">
                                                        {item.name}
                                                    </p>
                                                    {item.price_cents !==
                                                        undefined && (
                                                        <p className="mt-2 font-semibold">
                                                            DA{' '}
                                                            {formatAmount(
                                                                item.price_cents /
                                                                    100,
                                                            )}
                                                        </p>
                                                    )}
                                                    {item.stock_quantity !==
                                                        undefined && (
                                                        <p className="mt-1 text-xs text-muted-foreground">
                                                            {item.stock_quantity >
                                                            0
                                                                ? t(
                                                                      'catalog.in_stock',
                                                                  )
                                                                : t(
                                                                      'catalog.out_of_stock',
                                                                  )}
                                                        </p>
                                                    )}
                                                    {item.code && (
                                                        <p className="mt-1 text-xs text-muted-foreground">
                                                            {item.code}
                                                        </p>
                                                    )}
                                                </div>
                                            </Link>
                                            {item.price_cents !== undefined && (
                                                <div className="px-3 pb-3 sm:px-4 sm:pb-4">
                                                    <AddToCartButton
                                                        product={{
                                                            id: Number(item.id),
                                                            stock_quantity:
                                                                item.stock_quantity ??
                                                                0,
                                                            is_purchasable:
                                                                item.is_purchasable,
                                                        }}
                                                        compact
                                                    />
                                                </div>
                                            )}
                                        </article>
                                    ))}
                                </div>
                            )}
                        </section>
                    ))}
                    {sections.length === 0 && (
                        <div className="rounded-3xl border border-dashed p-12 text-center">
                            <h2 className="text-xl font-semibold">
                                {t('home.catalog_ready')}
                            </h2>
                            <p className="mt-2 text-muted-foreground">
                                {t('home.check_back')}
                            </p>
                        </div>
                    )}
                </div>
            </main>
        </StorefrontLayout>
    );
}

function titleFor(type: string, t: ReturnType<typeof useT>) {
    const keys: Record<
        string,
        | 'home.featured_products'
        | 'home.new_arrivals'
        | 'home.popular_cards'
        | 'home.featured_sets'
        | 'home.categories'
    > = {
        featured_products: 'home.featured_products',
        new_arrivals: 'home.new_arrivals',
        popular_cards: 'home.popular_cards',
        featured_sets: 'home.featured_sets',
        category_nav: 'home.categories',
    };
    const key = keys[type];
    return key
        ? t(key)
        : type
              .replaceAll('_', ' ')
              .replace(/^./, (letter) => letter.toUpperCase());
}

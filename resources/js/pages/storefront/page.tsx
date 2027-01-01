import { Head, Link } from '@inertiajs/react';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useT } from '@/lib/i18n';
export default function StaticPage({
    page,
    meta,
}: {
    page: { title: string; slug: string; excerpt: string | null; html: string };
    meta: { title: string; description: string };
}) {
    const t = useT();
    return (
        <StorefrontLayout>
            <Head title={meta.title}>
                <meta name="description" content={meta.description} />
                <link rel="canonical" href={window.location.href} />
            </Head>
            <main className="mx-auto max-w-4xl px-4 py-12 sm:px-6">
                <p className="text-sm text-muted-foreground">
                    <Link href="/">{t('public.home')}</Link> /{' '}
                    {t('public.information')}
                </p>
                <h1 className="mt-3 text-4xl font-semibold tracking-tight">
                    {page.title}
                </h1>
                {page.excerpt && (
                    <p className="mt-4 text-lg text-muted-foreground">
                        {page.excerpt}
                    </p>
                )}
                <article
                    className="prose prose-neutral dark:prose-invert mt-8 max-w-none"
                    dangerouslySetInnerHTML={{ __html: page.html }}
                />
            </main>
        </StorefrontLayout>
    );
}

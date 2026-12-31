import { Head } from '@inertiajs/react';

export function SeoHead({
    title,
    noindex,
}: {
    title?: string;
    noindex?: boolean;
}) {
    return (
        <Head title={title}>
            {noindex && <meta name="robots" content="noindex,follow" />}
        </Head>
    );
}

import { Head } from '@inertiajs/react';
export function AccountPageHeader({
    title,
    description,
}: {
    title?: string;
    description?: string;
}) {
    return (
        <>
            <Head title={title} />
            {title && (
                <h1 className="text-2xl font-semibold tracking-tight">
                    {title}
                </h1>
            )}
            {description && (
                <p className="mt-1 text-sm text-muted-foreground">
                    {description}
                </p>
            )}
        </>
    );
}

export default AccountPageHeader;

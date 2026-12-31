import { Head, Link, router } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';

type SectionRow = {
    id: number;
    type: string;
    title: string | null;
    subtitle: string | null;
    config: { limit?: number; product_ids?: number[] };
    sort_order: number;
    is_active: boolean;
};

type Props = {
    sections: SectionRow[];
    types: Record<string, string>;
};

export default function AdminHomepageSectionsIndex({ sections, types }: Props) {
    const [pendingDelete, setPendingDelete] = useState<SectionRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const confirmDelete = () => {
        if (!pendingDelete) return;
        setProcessing(true);
        router.delete(`/admin/homepage-sections/${pendingDelete.id}`, {
            onFinish: () => {
                setProcessing(false);
                setPendingDelete(null);
            },
        });
    };

    return (
        <>
            <Head title="Homepage sections" />
            <main className="space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Homepage sections
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Control the ordered sections rendered on the
                            storefront homepage.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/homepage-sections/create">
                            <Plus className="mr-1.5 size-4" />
                            New section
                        </Link>
                    </Button>
                </header>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[650px] text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">Order</th>
                                <th className="px-4 py-3 font-medium">Title</th>
                                <th className="px-4 py-3 font-medium">Type</th>
                                <th className="px-4 py-3 font-medium">
                                    Config
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {sections.map((section) => (
                                <tr
                                    key={section.id}
                                    className="hover:bg-muted/40"
                                >
                                    <td className="px-4 py-3 tabular-nums">
                                        {section.sort_order}
                                    </td>
                                    <td className="px-4 py-3">
                                        <p className="font-medium">
                                            {section.title || '(No title)'}
                                        </p>
                                        {section.subtitle && (
                                            <p className="text-xs text-muted-foreground">
                                                {section.subtitle}
                                            </p>
                                        )}
                                    </td>
                                    <td className="px-4 py-3">
                                        {types[section.type] ?? section.type}
                                    </td>
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        {section.type === 'custom_products'
                                            ? `${section.config.product_ids?.length ?? 0} selected products`
                                            : `Limit: ${section.config.limit ?? 8}`}
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge
                                            status={
                                                section.is_active
                                                    ? 'active'
                                                    : 'inactive'
                                            }
                                        />
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <div className="inline-flex items-center gap-2">
                                            <Link
                                                href={`/admin/homepage-sections/${section.id}/edit`}
                                                className="text-sm underline"
                                            >
                                                Edit
                                            </Link>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Delete section"
                                                onClick={() =>
                                                    setPendingDelete(section)
                                                }
                                            >
                                                <Trash2 className="size-4 text-destructive" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {sections.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No homepage sections configured. The
                                        storefront will use default sections
                                        until you add one.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </main>

            <ConfirmDialog
                open={pendingDelete !== null}
                onOpenChange={(open) => {
                    if (!open) setPendingDelete(null);
                }}
                title="Delete homepage section?"
                description="This removes the section from the storefront homepage."
                confirmLabel="Delete"
                destructive
                processing={processing}
                onConfirm={confirmDelete}
            />
        </>
    );
}

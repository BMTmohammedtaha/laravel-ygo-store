import { Head, Link, router } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';

type BannerRow = {
    id: number;
    title: string | null;
    subtitle: string | null;
    image_path: string;
    link_url: string | null;
    link_label: string | null;
    placement: string;
    sort_order: number;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
};

type Props = {
    banners: BannerRow[];
    filters: { placement: string | null; status: string | null };
    placements: Record<string, string>;
};

export default function AdminBannersIndex({
    banners,
    filters,
    placements,
}: Props) {
    const [pendingDelete, setPendingDelete] = useState<BannerRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const applyFilter = (key: 'placement' | 'status', value: string) => {
        router.get(
            '/admin/banners',
            { ...filters, [key]: value || undefined },
            { preserveState: true, replace: true },
        );
    };

    const confirmDelete = () => {
        if (!pendingDelete) return;
        setProcessing(true);
        router.delete(`/admin/banners/${pendingDelete.id}`, {
            onFinish: () => {
                setProcessing(false);
                setPendingDelete(null);
            },
        });
    };

    return (
        <>
            <Head title="Banners" />
            <main className="space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Banners</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Promotional banners shown on the storefront.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/banners/create">
                            <Plus className="mr-1.5 size-4" />
                            New banner
                        </Link>
                    </Button>
                </header>

                <div className="grid gap-3 rounded-lg border p-4 sm:grid-cols-2">
                    <label className="text-sm">
                        <span className="text-xs text-muted-foreground">
                            Placement
                        </span>
                        <select
                            className="mt-1 h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={filters.placement ?? ''}
                            onChange={(e) =>
                                applyFilter('placement', e.target.value)
                            }
                        >
                            <option value="">All placements</option>
                            {Object.entries(placements).map(
                                ([value, label]) => (
                                    <option key={value} value={value}>
                                        {label}
                                    </option>
                                ),
                            )}
                        </select>
                    </label>
                    <label className="text-sm">
                        <span className="text-xs text-muted-foreground">
                            Status
                        </span>
                        <select
                            className="mt-1 h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={filters.status ?? ''}
                            onChange={(e) =>
                                applyFilter('status', e.target.value)
                            }
                        >
                            <option value="">All statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </label>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    {banners.map((banner) => (
                        <article
                            key={banner.id}
                            className="overflow-hidden rounded-lg border bg-card"
                        >
                            <div className="aspect-[16/7] w-full overflow-hidden bg-muted">
                                <img
                                    src={`/storage/${banner.image_path}`}
                                    alt={banner.title || 'Banner preview'}
                                    className="h-full w-full object-cover"
                                />
                            </div>
                            <div className="space-y-3 p-4">
                                <div className="flex items-start justify-between gap-2">
                                    <div className="min-w-0">
                                        <h2 className="truncate font-semibold">
                                            {banner.title ||
                                                '(Untitled banner)'}
                                        </h2>
                                        {banner.subtitle && (
                                            <p className="truncate text-xs text-muted-foreground">
                                                {banner.subtitle}
                                            </p>
                                        )}
                                    </div>
                                    <StatusBadge
                                        status={
                                            banner.is_active
                                                ? 'active'
                                                : 'inactive'
                                        }
                                    />
                                </div>
                                <div className="flex flex-wrap gap-2 text-xs text-muted-foreground">
                                    <span className="rounded bg-muted px-2 py-0.5">
                                        {placements[banner.placement] ??
                                            banner.placement}
                                    </span>
                                    <span>Order {banner.sort_order}</span>
                                    {banner.link_url && (
                                        <span className="truncate">
                                            {banner.link_url}
                                        </span>
                                    )}
                                </div>
                                <div className="flex items-center justify-end gap-2 border-t pt-3">
                                    <Button variant="outline" size="sm" asChild>
                                        <Link
                                            href={`/admin/banners/${banner.id}/edit`}
                                        >
                                            Edit
                                        </Link>
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Delete banner"
                                        onClick={() => setPendingDelete(banner)}
                                    >
                                        <Trash2 className="size-4 text-destructive" />
                                    </Button>
                                </div>
                            </div>
                        </article>
                    ))}
                    {banners.length === 0 && (
                        <p className="col-span-full rounded-lg border py-12 text-center text-sm text-muted-foreground">
                            No banners found.
                        </p>
                    )}
                </div>
            </main>

            <ConfirmDialog
                open={pendingDelete !== null}
                onOpenChange={(open) => {
                    if (!open) setPendingDelete(null);
                }}
                title="Delete banner?"
                description="This removes the banner and deletes its uploaded image file."
                confirmLabel="Delete"
                destructive
                processing={processing}
                onConfirm={confirmDelete}
            />
        </>
    );
}

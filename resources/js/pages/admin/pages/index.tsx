import { Head, Link, router } from '@inertiajs/react';
import { ExternalLink, Plus, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/store/pagination';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginator } from '@/types';

type PageRow = {
    id: number;
    slug: string;
    title: string;
    excerpt: string | null;
    is_published: boolean;
    is_reserved: boolean;
    published_at: string | null;
    updated_at: string | null;
    public_url: string;
};

type Props = {
    pages: Paginator<PageRow>;
    filters: { status: string | null; search: string | null };
    errors?: Record<string, string>;
};

export default function AdminPagesIndex({
    pages,
    filters,
    errors = {},
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [pendingDelete, setPendingDelete] = useState<PageRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const applyFilter = (key: 'status' | 'search', value: string) => {
        router.get(
            '/admin/pages',
            { ...filters, [key]: value || undefined },
            { preserveState: true, replace: true },
        );
    };

    const confirmDelete = () => {
        if (!pendingDelete) return;
        setProcessing(true);
        router.delete(`/admin/pages/${pendingDelete.id}`, {
            onFinish: () => {
                setProcessing(false);
                setPendingDelete(null);
            },
        });
    };

    return (
        <>
            <Head title="Pages" />
            <main className="space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Pages</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Manage static policies and custom storefront content
                            pages.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/pages/create">
                            <Plus className="mr-1.5 size-4" />
                            New page
                        </Link>
                    </Button>
                </header>

                <InputError message={errors.page} />

                <div className="grid gap-3 rounded-lg border p-4 sm:grid-cols-3">
                    <form
                        className="sm:col-span-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilter('search', search);
                        }}
                    >
                        <label
                            htmlFor="page-search"
                            className="text-xs text-muted-foreground"
                        >
                            Search
                        </label>
                        <div className="mt-1 flex gap-2">
                            <Input
                                id="page-search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Title or slug"
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                size="icon"
                                aria-label="Search pages"
                            >
                                <Search className="size-4" />
                            </Button>
                        </div>
                    </form>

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
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </label>
                </div>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[650px] text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">Title</th>
                                <th className="px-4 py-3 font-medium">Slug</th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Published
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {pages.data.map((page) => (
                                <tr key={page.id} className="hover:bg-muted/40">
                                    <td className="px-4 py-3">
                                        <Link
                                            href={`/admin/pages/${page.id}/edit`}
                                            className="font-medium hover:underline"
                                        >
                                            {page.title}
                                        </Link>
                                        {page.is_reserved && (
                                            <span className="ml-2 rounded bg-muted px-1.5 py-0.5 text-xs text-muted-foreground">
                                                Reserved
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 font-mono text-xs text-muted-foreground">
                                        {page.slug}
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge
                                            status={
                                                page.is_published
                                                    ? 'published'
                                                    : 'draft'
                                            }
                                        />
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {page.published_at
                                            ? new Date(
                                                  page.published_at,
                                              ).toLocaleDateString()
                                            : '—'}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <div className="inline-flex items-center gap-2">
                                            {page.is_published && (
                                                <a
                                                    href={page.public_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="text-muted-foreground hover:text-foreground"
                                                    aria-label={`View ${page.title}`}
                                                >
                                                    <ExternalLink className="size-4" />
                                                </a>
                                            )}
                                            <Link
                                                href={`/admin/pages/${page.id}/edit`}
                                                className="text-sm underline"
                                            >
                                                Edit
                                            </Link>
                                            {!page.is_reserved && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Delete ${page.title}`}
                                                    onClick={() =>
                                                        setPendingDelete(page)
                                                    }
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </Button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {pages.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No pages found.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={pages} />
            </main>

            <ConfirmDialog
                open={pendingDelete !== null}
                onOpenChange={(open) => {
                    if (!open) setPendingDelete(null);
                }}
                title="Delete page?"
                description={`Permanently delete "${pendingDelete?.title}"?`}
                confirmLabel="Delete"
                destructive
                processing={processing}
                onConfirm={confirmDelete}
            />
        </>
    );
}

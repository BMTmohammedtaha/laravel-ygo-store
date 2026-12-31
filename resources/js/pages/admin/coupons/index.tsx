import { Head, Link, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { Pagination } from '@/components/store/pagination';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginator } from '@/types';

type CouponRow = {
    id: number;
    code: string;
    description: string | null;
    type: string;
    value_formatted: string;
    scope: string;
    usage_limit: number | null;
    per_user_limit: number | null;
    valid_usages_count: number;
    starts_at: string | null;
    expires_at: string | null;
    is_active: boolean;
    computed_status: string;
};

type Props = {
    coupons: Paginator<CouponRow>;
    filters: { status: string | null; search: string | null };
};

export default function AdminCouponsIndex({ coupons, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');

    const applyFilter = (key: 'status' | 'search', value: string) => {
        router.get(
            '/admin/coupons',
            { ...filters, [key]: value || undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Coupons" />
            <main className="space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Coupons</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Manage discount codes, eligibility scopes, and usage
                            limits.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/coupons/create">
                            <Plus className="mr-1.5 size-4" />
                            New coupon
                        </Link>
                    </Button>
                </header>

                <div className="grid gap-3 rounded-lg border p-4 sm:grid-cols-3">
                    <form
                        className="sm:col-span-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilter('search', search);
                        }}
                    >
                        <label
                            htmlFor="coupon-search"
                            className="text-xs text-muted-foreground"
                        >
                            Search by code
                        </label>
                        <div className="mt-1 flex gap-2">
                            <Input
                                id="coupon-search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="SUMMER20"
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                size="icon"
                                aria-label="Search coupons"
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
                            <option value="active">Active</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="expired">Expired</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </label>
                </div>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[700px] text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">Code</th>
                                <th className="px-4 py-3 font-medium">
                                    Discount
                                </th>
                                <th className="px-4 py-3 font-medium">Scope</th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Uses
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Window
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
                            {coupons.data.map((coupon) => (
                                <tr
                                    key={coupon.id}
                                    className="hover:bg-muted/40"
                                >
                                    <td className="px-4 py-3">
                                        <Link
                                            href={`/admin/coupons/${coupon.id}`}
                                            className="font-mono font-semibold hover:underline"
                                        >
                                            {coupon.code}
                                        </Link>
                                        {coupon.description && (
                                            <p className="truncate text-xs text-muted-foreground">
                                                {coupon.description}
                                            </p>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 tabular-nums">
                                        {coupon.value_formatted}
                                    </td>
                                    <td className="px-4 py-3 capitalize">
                                        {coupon.scope}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums">
                                        {coupon.valid_usages_count}
                                        {coupon.usage_limit !== null
                                            ? ` / ${coupon.usage_limit}`
                                            : ''}
                                    </td>
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        {coupon.starts_at
                                            ? new Date(
                                                  coupon.starts_at,
                                              ).toLocaleDateString()
                                            : 'Now'}{' '}
                                        →{' '}
                                        {coupon.expires_at
                                            ? new Date(
                                                  coupon.expires_at,
                                              ).toLocaleDateString()
                                            : 'No expiry'}
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge
                                            status={coupon.computed_status}
                                        />
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <Link
                                            href={`/admin/coupons/${coupon.id}/edit`}
                                            className="text-sm underline"
                                        >
                                            Edit
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                            {coupons.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No coupons found.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={coupons} />
            </main>
        </>
    );
}

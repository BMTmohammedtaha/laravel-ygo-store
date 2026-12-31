import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { Pagination } from '@/components/store/pagination';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginator } from '@/types';

type CustomerRow = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    orders_count: number;
    last_login_at: string | null;
    created_at: string | null;
};

type Props = {
    customers: Paginator<CustomerRow>;
    filters: { search: string | null; status: string | null };
    can: { manage: boolean };
};

export default function AdminCustomersIndex({ customers, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');

    const applyFilter = (key: 'search' | 'status', value: string) => {
        router.get(
            '/admin/customers',
            { ...filters, [key]: value || undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Customers" />
            <main className="space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Customers</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Registered storefront accounts without admin access.
                        </p>
                    </div>
                    <p className="text-sm text-muted-foreground">
                        {customers.total}{' '}
                        {customers.total === 1 ? 'customer' : 'customers'}
                    </p>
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
                            htmlFor="customer-search"
                            className="text-xs text-muted-foreground"
                        >
                            Search
                        </label>
                        <div className="mt-1 flex gap-2">
                            <Input
                                id="customer-search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Name, email, or phone"
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                size="icon"
                                aria-label="Search customers"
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
                            <option value="inactive">Inactive</option>
                        </select>
                    </label>
                </div>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[700px] text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">Name</th>
                                <th className="px-4 py-3 font-medium">Email</th>
                                <th className="px-4 py-3 font-medium">Phone</th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Orders
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Registered
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Last login
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {customers.data.map((customer) => (
                                <tr
                                    key={customer.id}
                                    className="hover:bg-muted/40"
                                >
                                    <td className="px-4 py-3 font-medium">
                                        <Link
                                            href={`/admin/customers/${customer.id}`}
                                            className="hover:underline"
                                        >
                                            {customer.name}
                                        </Link>
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {customer.email}
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {customer.phone || '—'}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums">
                                        {customer.orders_count}
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {customer.created_at
                                            ? new Date(
                                                  customer.created_at,
                                              ).toLocaleDateString()
                                            : '—'}
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {customer.last_login_at
                                            ? new Date(
                                                  customer.last_login_at,
                                              ).toLocaleString()
                                            : 'Never'}
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge
                                            status={
                                                customer.is_active
                                                    ? 'active'
                                                    : 'inactive'
                                            }
                                        />
                                    </td>
                                </tr>
                            ))}
                            {customers.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No customers found.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={customers} />
            </main>
        </>
    );
}

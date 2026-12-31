import { Head, Link, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { Pagination } from '@/components/store/pagination';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginator } from '@/types';

type StaffRow = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    last_login_at: string | null;
    roles: { id: number; name: string; label: string }[];
    can_edit: boolean;
    is_self: boolean;
};

type Props = {
    users: Paginator<StaffRow>;
    filters: {
        search: string | null;
        role: string | null;
        status: string | null;
    };
    roles: { id: number; name: string; label: string }[];
    actor_is_admin: boolean;
};

export default function AdminUsersIndex({ users, filters, roles }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');

    const applyFilter = (key: 'search' | 'role' | 'status', value: string) => {
        router.get(
            '/admin/users',
            { ...filters, [key]: value || undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Admin users" />
            <main className="space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Admin users</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Staff and administrator accounts with admin panel
                            access.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/users/create">
                            <Plus className="mr-1.5 size-4" />
                            New staff user
                        </Link>
                    </Button>
                </header>

                <div className="grid gap-3 rounded-lg border p-4 sm:grid-cols-4">
                    <form
                        className="sm:col-span-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilter('search', search);
                        }}
                    >
                        <label
                            htmlFor="user-search"
                            className="text-xs text-muted-foreground"
                        >
                            Search
                        </label>
                        <div className="mt-1 flex gap-2">
                            <Input
                                id="user-search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Name, email, or phone"
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                size="icon"
                                aria-label="Search users"
                            >
                                <Search className="size-4" />
                            </Button>
                        </div>
                    </form>

                    <label className="text-sm">
                        <span className="text-xs text-muted-foreground">
                            Role
                        </span>
                        <select
                            className="mt-1 h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={filters.role ?? ''}
                            onChange={(e) =>
                                applyFilter('role', e.target.value)
                            }
                        >
                            <option value="">All roles</option>
                            {roles.map((role) => (
                                <option key={role.id} value={role.name}>
                                    {role.label}
                                </option>
                            ))}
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

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[700px] text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">Name</th>
                                <th className="px-4 py-3 font-medium">Email</th>
                                <th className="px-4 py-3 font-medium">Roles</th>
                                <th className="px-4 py-3 font-medium">
                                    Last login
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
                            {users.data.map((user) => (
                                <tr key={user.id} className="hover:bg-muted/40">
                                    <td className="px-4 py-3 font-medium">
                                        <Link
                                            href={`/admin/users/${user.id}`}
                                            className="hover:underline"
                                        >
                                            {user.name}
                                        </Link>
                                        {user.is_self && (
                                            <span className="ml-2 rounded bg-muted px-1.5 py-0.5 text-xs text-muted-foreground">
                                                You
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {user.email}
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-wrap gap-1">
                                            {user.roles.map((role) => (
                                                <span
                                                    key={role.id}
                                                    className="rounded bg-muted px-2 py-0.5 text-xs"
                                                >
                                                    {role.label}
                                                </span>
                                            ))}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {user.last_login_at
                                            ? new Date(
                                                  user.last_login_at,
                                              ).toLocaleString()
                                            : 'Never'}
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge
                                            status={
                                                user.is_active
                                                    ? 'active'
                                                    : 'inactive'
                                            }
                                        />
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {user.can_edit ? (
                                            <Link
                                                href={`/admin/users/${user.id}/edit`}
                                                className="text-sm underline"
                                            >
                                                Edit
                                            </Link>
                                        ) : (
                                            <span className="text-xs text-muted-foreground">
                                                Restricted
                                            </span>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {users.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No staff users found.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={users} />
            </main>
        </>
    );
}

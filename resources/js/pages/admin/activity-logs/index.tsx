import { Head, router } from '@inertiajs/react';
import { ChevronDown, ChevronRight, Search, X } from 'lucide-react';
import { Fragment, useState } from 'react';
import { Pagination } from '@/components/store/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginator } from '@/types';

type LogRow = {
    id: number;
    event: string;
    description: string | null;
    subject_type: string | null;
    subject_label: string | null;
    subject_id: number | null;
    properties: Record<string, unknown> | null;
    ip_address: string | null;
    user: { id: number; name: string; email: string } | null;
    created_at: string | null;
};

type Props = {
    logs: Paginator<LogRow>;
    filters: {
        event: string | null;
        user_id: string | null;
        subject_type: string | null;
        from: string | null;
        to: string | null;
        q: string | null;
    };
    events: string[];
    subject_types: { value: string; label: string }[];
    users: { id: number; name: string; email: string }[];
};

export default function AdminActivityLogsIndex({
    logs,
    filters,
    events,
    subject_types,
    users,
}: Props) {
    const [search, setSearch] = useState(filters.q ?? '');
    const [expandedId, setExpandedId] = useState<number | null>(null);

    const applyFilter = (key: keyof Props['filters'], value: string) => {
        router.get(
            '/admin/activity-logs',
            { ...filters, [key]: value || undefined },
            { preserveState: true, replace: true },
        );
    };

    const hasFilters = Object.values(filters).some(
        (v) => v !== null && v !== '',
    );

    return (
        <>
            <Head title="Activity logs" />
            <main className="space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Activity logs
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Read-only audit trail of administrative actions.
                        </p>
                    </div>
                    <p className="text-sm text-muted-foreground">
                        {logs.total} {logs.total === 1 ? 'entry' : 'entries'}
                    </p>
                </header>

                <div className="grid gap-3 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-6">
                    <form
                        className="sm:col-span-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilter('q', search);
                        }}
                    >
                        <label
                            htmlFor="log-search"
                            className="text-xs text-muted-foreground"
                        >
                            Search
                        </label>
                        <div className="mt-1 flex gap-2">
                            <Input
                                id="log-search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Event or description"
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                size="icon"
                                aria-label="Search logs"
                            >
                                <Search className="size-4" />
                            </Button>
                        </div>
                    </form>

                    <label className="text-sm">
                        <span className="text-xs text-muted-foreground">
                            Event
                        </span>
                        <select
                            className="mt-1 h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={filters.event ?? ''}
                            onChange={(e) =>
                                applyFilter('event', e.target.value)
                            }
                        >
                            <option value="">All events</option>
                            {events.map((event) => (
                                <option key={event} value={event}>
                                    {event}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="text-sm">
                        <span className="text-xs text-muted-foreground">
                            User
                        </span>
                        <select
                            className="mt-1 h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={filters.user_id ?? ''}
                            onChange={(e) =>
                                applyFilter('user_id', e.target.value)
                            }
                        >
                            <option value="">All users</option>
                            {users.map((user) => (
                                <option key={user.id} value={String(user.id)}>
                                    {user.name}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="text-sm">
                        <span className="text-xs text-muted-foreground">
                            Subject
                        </span>
                        <select
                            className="mt-1 h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={filters.subject_type ?? ''}
                            onChange={(e) =>
                                applyFilter('subject_type', e.target.value)
                            }
                        >
                            <option value="">All subjects</option>
                            {subject_types.map((st) => (
                                <option key={st.value} value={st.value}>
                                    {st.label}
                                </option>
                            ))}
                        </select>
                    </label>

                    <div className="grid grid-cols-2 gap-2">
                        <label className="text-sm">
                            <span className="text-xs text-muted-foreground">
                                From
                            </span>
                            <Input
                                type="date"
                                className="mt-1"
                                value={filters.from ?? ''}
                                onChange={(e) =>
                                    applyFilter('from', e.target.value)
                                }
                            />
                        </label>
                        <label className="text-sm">
                            <span className="text-xs text-muted-foreground">
                                To
                            </span>
                            <Input
                                type="date"
                                className="mt-1"
                                value={filters.to ?? ''}
                                onChange={(e) =>
                                    applyFilter('to', e.target.value)
                                }
                            />
                        </label>
                    </div>

                    {hasFilters && (
                        <div className="sm:col-span-2 lg:col-span-6">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => {
                                    setSearch('');
                                    router.get(
                                        '/admin/activity-logs',
                                        {},
                                        { preserveState: true, replace: true },
                                    );
                                }}
                            >
                                <X className="mr-1 size-3.5" />
                                Clear filters
                            </Button>
                        </div>
                    )}
                </div>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[780px] text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="w-10 px-3 py-3" />
                                <th className="px-4 py-3 font-medium">When</th>
                                <th className="px-4 py-3 font-medium">Event</th>
                                <th className="px-4 py-3 font-medium">
                                    Description
                                </th>
                                <th className="px-4 py-3 font-medium">User</th>
                                <th className="px-4 py-3 font-medium">
                                    Subject
                                </th>
                                <th className="px-4 py-3 font-medium">IP</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {logs.data.map((log) => {
                                const hasProps =
                                    log.properties !== null &&
                                    Object.keys(log.properties).length > 0;
                                const isExpanded = expandedId === log.id;
                                return (
                                    <Fragment key={log.id}>
                                        <tr className="hover:bg-muted/40">
                                            <td className="px-3 py-3">
                                                {hasProps && (
                                                    <button
                                                        type="button"
                                                        aria-expanded={
                                                            isExpanded
                                                        }
                                                        aria-label="Toggle properties"
                                                        onClick={() =>
                                                            setExpandedId(
                                                                isExpanded
                                                                    ? null
                                                                    : log.id,
                                                            )
                                                        }
                                                        className="rounded p-1 hover:bg-muted"
                                                    >
                                                        {isExpanded ? (
                                                            <ChevronDown className="size-4" />
                                                        ) : (
                                                            <ChevronRight className="size-4" />
                                                        )}
                                                    </button>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-xs whitespace-nowrap text-muted-foreground">
                                                {log.created_at
                                                    ? new Date(
                                                          log.created_at,
                                                      ).toLocaleString()
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-3 font-mono text-xs">
                                                {log.event}
                                            </td>
                                            <td className="px-4 py-3">
                                                {log.description ?? '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                {log.user ? (
                                                    <div>
                                                        <p className="font-medium">
                                                            {log.user.name}
                                                        </p>
                                                        <p className="text-xs text-muted-foreground">
                                                            {log.user.email}
                                                        </p>
                                                    </div>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        System
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">
                                                {log.subject_label
                                                    ? `${log.subject_label} #${log.subject_id}`
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-3 font-mono text-xs text-muted-foreground">
                                                {log.ip_address ?? '—'}
                                            </td>
                                        </tr>
                                        {isExpanded && hasProps && (
                                            <tr
                                                key={`${log.id}-props`}
                                                className="bg-muted/20"
                                            >
                                                <td colSpan={7} className="p-4">
                                                    <pre className="overflow-x-auto rounded-md border bg-background p-3 font-mono text-xs">
                                                        {JSON.stringify(
                                                            log.properties,
                                                            null,
                                                            2,
                                                        )}
                                                    </pre>
                                                </td>
                                            </tr>
                                        )}
                                    </Fragment>
                                );
                            })}
                            {logs.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No activity log entries match your
                                        filters.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={logs} />
            </main>
        </>
    );
}

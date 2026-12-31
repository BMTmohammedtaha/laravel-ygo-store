import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { Pagination } from '@/components/store/pagination';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginator } from '@/types';

type MessageRow = {
    id: number;
    name: string;
    email: string;
    subject: string;
    status: string;
    read_at: string | null;
    created_at: string | null;
};

type Props = {
    messages: Paginator<MessageRow>;
    unread_count: number;
    filters: { status: string | null; q: string | null };
    statuses: Record<string, string>;
};

export default function AdminContactMessagesIndex({
    messages,
    unread_count,
    filters,
    statuses,
}: Props) {
    const [search, setSearch] = useState(filters.q ?? '');

    const applyFilter = (key: 'status' | 'q', value: string) => {
        router.get(
            '/admin/contact-messages',
            { ...filters, [key]: value || undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Contact messages" />
            <main className="space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Contact messages
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Inbox for inquiries submitted through the storefront
                            contact form.
                        </p>
                    </div>
                    <p className="text-sm font-medium">{unread_count} unread</p>
                </header>

                <div className="grid gap-3 rounded-lg border p-4 sm:grid-cols-3">
                    <form
                        className="sm:col-span-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilter('q', search);
                        }}
                    >
                        <label
                            htmlFor="contact-search"
                            className="text-xs text-muted-foreground"
                        >
                            Search
                        </label>
                        <div className="mt-1 flex gap-2">
                            <Input
                                id="contact-search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Sender name, email, or subject"
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                size="icon"
                                aria-label="Search messages"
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
                            {Object.entries(statuses).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </label>
                </div>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[650px] text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Sender
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Subject
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Received
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {messages.data.map((message) => {
                                const isUnread = message.status === 'new';
                                return (
                                    <tr
                                        key={message.id}
                                        className={`hover:bg-muted/40 ${isUnread ? 'bg-primary/5' : ''}`}
                                    >
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-2">
                                                {isUnread && (
                                                    <span
                                                        className="size-2 rounded-full bg-primary"
                                                        aria-label="Unread"
                                                    />
                                                )}
                                                <StatusBadge
                                                    status={message.status}
                                                />
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <p
                                                className={
                                                    isUnread
                                                        ? 'font-semibold'
                                                        : 'font-medium'
                                                }
                                            >
                                                {message.name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {message.email}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={`/admin/contact-messages/${message.id}`}
                                                className={`hover:underline ${isUnread ? 'font-semibold' : ''}`}
                                            >
                                                {message.subject}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {message.created_at
                                                ? new Date(
                                                      message.created_at,
                                                  ).toLocaleString()
                                                : '—'}
                                        </td>
                                    </tr>
                                );
                            })}
                            {messages.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No contact messages found.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={messages} />
            </main>
        </>
    );
}

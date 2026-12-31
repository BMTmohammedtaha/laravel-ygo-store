import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';

type Props = {
    staff_user: {
        id: number;
        name: string;
        email: string;
        phone: string | null;
        is_active: boolean;
        email_verified_at: string | null;
        last_login_at: string | null;
        created_at: string | null;
        roles: { id: number; name: string; label: string }[];
        is_self: boolean;
        can_edit: boolean;
    };
    recent_activity: {
        id: number;
        event: string;
        description: string | null;
        created_at: string | null;
    }[];
    errors?: Record<string, string>;
};

export default function AdminUserShow({
    staff_user,
    recent_activity,
    errors = {},
}: Props) {
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const handleDelete = () => {
        setProcessing(true);
        router.delete(`/admin/users/${staff_user.id}`, {
            onFinish: () => {
                setProcessing(false);
                setConfirmOpen(false);
            },
        });
    };

    return (
        <>
            <Head title={staff_user.name} />
            <main className="mx-auto w-full max-w-5xl space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href="/admin/users"
                            className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >
                            <ArrowLeft className="size-4" />
                            Back to users
                        </Link>
                        <div className="mt-2 flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold">
                                {staff_user.name}
                            </h1>
                            <StatusBadge
                                status={
                                    staff_user.is_active ? 'active' : 'inactive'
                                }
                            />
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {staff_user.email}
                            {staff_user.phone ? ` · ${staff_user.phone}` : ''}
                        </p>
                    </div>

                    {staff_user.can_edit && (
                        <div className="flex gap-2">
                            <Button variant="outline" asChild>
                                <Link
                                    href={`/admin/users/${staff_user.id}/edit`}
                                >
                                    Edit
                                </Link>
                            </Button>
                            {!staff_user.is_self && (
                                <Button
                                    variant="destructive"
                                    onClick={() => setConfirmOpen(true)}
                                >
                                    Delete
                                </Button>
                            )}
                        </div>
                    )}
                </div>

                <InputError message={errors.user} />

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="space-y-3 rounded-lg border p-4">
                        <h2 className="font-semibold">Account info</h2>
                        <dl className="space-y-2 text-sm">
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Roles
                                </dt>
                                <dd className="mt-1 flex flex-wrap gap-1">
                                    {staff_user.roles.map((role) => (
                                        <span
                                            key={role.id}
                                            className="rounded bg-muted px-2 py-0.5 text-xs"
                                        >
                                            {role.label}
                                        </span>
                                    ))}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Email verification
                                </dt>
                                <dd>
                                    {staff_user.email_verified_at
                                        ? `Verified ${new Date(staff_user.email_verified_at).toLocaleDateString()}`
                                        : 'Pending verification'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Last login
                                </dt>
                                <dd>
                                    {staff_user.last_login_at
                                        ? new Date(
                                              staff_user.last_login_at,
                                          ).toLocaleString()
                                        : 'Never'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Created
                                </dt>
                                <dd>
                                    {staff_user.created_at
                                        ? new Date(
                                              staff_user.created_at,
                                          ).toLocaleString()
                                        : '—'}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section className="overflow-hidden rounded-lg border lg:col-span-2">
                        <div className="border-b p-4">
                            <h2 className="font-semibold">Recent activity</h2>
                        </div>
                        <ul className="divide-y">
                            {recent_activity.map((item) => (
                                <li key={item.id} className="p-4 text-sm">
                                    <p className="font-medium">
                                        {item.description ?? item.event}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {item.event} ·{' '}
                                        {item.created_at
                                            ? new Date(
                                                  item.created_at,
                                              ).toLocaleString()
                                            : '—'}
                                    </p>
                                </li>
                            ))}
                            {recent_activity.length === 0 && (
                                <li className="p-8 text-center text-sm text-muted-foreground">
                                    No activity recorded yet.
                                </li>
                            )}
                        </ul>
                    </section>
                </div>
            </main>

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title="Delete staff user?"
                description={`Permanently delete ${staff_user.email}? This action is blocked for yourself or the last active administrator.`}
                confirmLabel="Delete"
                destructive
                processing={processing}
                onConfirm={handleDelete}
            />
        </>
    );
}

import { Head, Link, router } from '@inertiajs/react';
import { Lock, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';

type RoleRow = {
    id: number;
    name: string;
    label: string;
    description: string | null;
    is_system: boolean;
    users_count: number;
    permissions_count: number;
    can_edit: boolean;
    can_delete: boolean;
};

type Props = {
    roles: RoleRow[];
    actor_is_admin: boolean;
    errors?: Record<string, string>;
};

export default function AdminRolesIndex({
    roles,
    actor_is_admin,
    errors = {},
}: Props) {
    const [pendingDelete, setPendingDelete] = useState<RoleRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const confirmDelete = () => {
        if (!pendingDelete) return;
        setProcessing(true);
        router.delete(`/admin/roles/${pendingDelete.id}`, {
            onFinish: () => {
                setProcessing(false);
                setPendingDelete(null);
            },
        });
    };

    return (
        <>
            <Head title="Roles & permissions" />
            <main className="space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Roles &amp; permissions
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Manage staff role permission matrices. System roles
                            are immutable.
                        </p>
                    </div>
                    {actor_is_admin && (
                        <Button asChild>
                            <Link href="/admin/roles/create">
                                <Plus className="mr-1.5 size-4" />
                                New role
                            </Link>
                        </Button>
                    )}
                </header>

                {!actor_is_admin && (
                    <p className="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-300">
                        View-only mode: only administrators can create, edit, or
                        delete roles.
                    </p>
                )}

                <InputError message={errors.role} />

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[650px] text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">Role</th>
                                <th className="px-4 py-3 font-medium">Slug</th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Permissions
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Users
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {roles.map((role) => (
                                <tr key={role.id} className="hover:bg-muted/40">
                                    <td className="px-4 py-3">
                                        <div className="flex items-center gap-2">
                                            <Link
                                                href={`/admin/roles/${role.id}/edit`}
                                                className="font-medium hover:underline"
                                            >
                                                {role.label}
                                            </Link>
                                            {role.is_system && (
                                                <span className="inline-flex items-center gap-1 rounded bg-muted px-1.5 py-0.5 text-xs text-muted-foreground">
                                                    <Lock className="size-3" />
                                                    System
                                                </span>
                                            )}
                                        </div>
                                        {role.description && (
                                            <p className="text-xs text-muted-foreground">
                                                {role.description}
                                            </p>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 font-mono text-xs text-muted-foreground">
                                        {role.name}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums">
                                        {role.name === 'admin'
                                            ? 'All (super admin)'
                                            : role.permissions_count}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums">
                                        {role.users_count}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <div className="inline-flex items-center gap-2">
                                            <Link
                                                href={`/admin/roles/${role.id}/edit`}
                                                className="text-sm underline"
                                            >
                                                {role.can_edit
                                                    ? 'Edit'
                                                    : 'View'}
                                            </Link>
                                            {role.can_delete && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Delete ${role.label}`}
                                                    onClick={() =>
                                                        setPendingDelete(role)
                                                    }
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </Button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </main>

            <ConfirmDialog
                open={pendingDelete !== null}
                onOpenChange={(open) => {
                    if (!open) setPendingDelete(null);
                }}
                title="Delete role?"
                description={`Permanently delete role "${pendingDelete?.label}"?`}
                confirmLabel="Delete"
                destructive
                processing={processing}
                onConfirm={confirmDelete}
            />
        </>
    );
}

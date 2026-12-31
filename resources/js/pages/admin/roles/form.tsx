import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Lock } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type PermissionGroup = {
    group: string;
    label: string;
    permissions: { id: number; name: string; label: string }[];
};

type RoleData = {
    id: number;
    name: string;
    label: string;
    description: string | null;
    is_system: boolean;
    permission_ids: number[];
    users_count: number;
};

type Props = {
    mode: 'create' | 'edit';
    role: RoleData | null;
    permission_groups: PermissionGroup[];
    read_only: boolean;
};

export default function AdminRoleForm({
    mode,
    role,
    permission_groups,
    read_only,
}: Props) {
    const form = useForm({
        name: role?.name ?? '',
        label: role?.label ?? '',
        description: role?.description ?? '',
        permissions: role?.permission_ids ?? ([] as number[]),
    });

    const togglePermission = (id: number, checked: boolean) => {
        if (read_only) return;
        if (checked) {
            form.setData('permissions', [
                ...form.data.permissions.filter((item) => item !== id),
                id,
            ]);
        } else {
            form.setData(
                'permissions',
                form.data.permissions.filter((item) => item !== id),
            );
        }
    };

    const toggleGroup = (group: PermissionGroup, selectAll: boolean) => {
        if (read_only) return;
        const ids = group.permissions.map((p) => p.id);
        if (selectAll) {
            form.setData(
                'permissions',
                Array.from(new Set([...form.data.permissions, ...ids])),
            );
        } else {
            form.setData(
                'permissions',
                form.data.permissions.filter((id) => !ids.includes(id)),
            );
        }
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (read_only) return;
        if (mode === 'create') {
            form.post('/admin/roles');
        } else if (role) {
            form.put(`/admin/roles/${role.id}`);
        }
    };

    const errors = form.errors as Record<string, string | undefined>;

    return (
        <>
            <Head
                title={mode === 'create' ? 'New role' : `Role: ${role?.label}`}
            />
            <main className="mx-auto w-full max-w-4xl space-y-6">
                <div>
                    <Link
                        href="/admin/roles"
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to roles
                    </Link>
                    <div className="mt-2 flex items-center gap-2">
                        <h1 className="text-2xl font-semibold">
                            {mode === 'create' ? 'Create role' : role?.label}
                        </h1>
                        {role?.is_system && (
                            <span className="inline-flex items-center gap-1 rounded bg-muted px-2 py-0.5 text-xs text-muted-foreground">
                                <Lock className="size-3" />
                                System role (immutable)
                            </span>
                        )}
                    </div>
                </div>

                {role?.name === 'admin' && (
                    <p className="rounded-md border bg-muted/40 px-4 py-3 text-sm text-muted-foreground">
                        All permissions (super admin). The administrator role
                        cannot be modified or deleted.
                    </p>
                )}

                <InputError message={errors.role} />

                <form
                    onSubmit={submit}
                    className="space-y-6 rounded-lg border p-6"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="label">Label</Label>
                            <Input
                                id="label"
                                disabled={read_only}
                                value={form.data.label}
                                onChange={(e) =>
                                    form.setData('label', e.target.value)
                                }
                                placeholder="Order Manager"
                            />
                            <InputError message={errors.label} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="name">Slug</Label>
                            <Input
                                id="name"
                                disabled={read_only}
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData(
                                        'name',
                                        e.target.value.toLowerCase(),
                                    )
                                }
                                placeholder="order_manager"
                                className="font-mono"
                            />
                            <InputError message={errors.name} />
                        </div>
                        <div className="space-y-1.5 sm:col-span-2">
                            <Label htmlFor="description">
                                Description (optional)
                            </Label>
                            <Input
                                id="description"
                                disabled={read_only}
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                            />
                            <InputError message={errors.description} />
                        </div>
                    </div>

                    <div className="space-y-4 border-t pt-4">
                        <h2 className="font-semibold">Permissions matrix</h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            {permission_groups.map((group) => {
                                const allChecked = group.permissions.every(
                                    (p) =>
                                        role?.name === 'admin' ||
                                        form.data.permissions.includes(p.id),
                                );
                                return (
                                    <fieldset
                                        key={group.group}
                                        className="space-y-2.5 rounded-md border p-4"
                                    >
                                        <div className="flex items-center justify-between gap-2 border-b pb-2">
                                            <legend className="text-sm font-semibold">
                                                {group.label}
                                            </legend>
                                            {!read_only && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        toggleGroup(
                                                            group,
                                                            !allChecked,
                                                        )
                                                    }
                                                    className="text-xs text-muted-foreground underline hover:text-foreground"
                                                >
                                                    {allChecked
                                                        ? 'Clear all'
                                                        : 'Select all'}
                                                </button>
                                            )}
                                        </div>
                                        <div className="space-y-2">
                                            {group.permissions.map(
                                                (permission) => {
                                                    const checked =
                                                        role?.name ===
                                                            'admin' ||
                                                        form.data.permissions.includes(
                                                            permission.id,
                                                        );
                                                    const checkboxId = `perm-${permission.id}`;
                                                    return (
                                                        <label
                                                            key={permission.id}
                                                            htmlFor={checkboxId}
                                                            className="flex cursor-pointer items-start gap-2.5 text-sm"
                                                        >
                                                            <Checkbox
                                                                id={checkboxId}
                                                                name="permissions[]"
                                                                disabled={
                                                                    read_only
                                                                }
                                                                checked={
                                                                    checked
                                                                }
                                                                onCheckedChange={(
                                                                    value,
                                                                ) =>
                                                                    togglePermission(
                                                                        permission.id,
                                                                        value ===
                                                                            true,
                                                                    )
                                                                }
                                                                className="mt-0.5"
                                                            />
                                                            <div>
                                                                <p className="leading-tight font-medium">
                                                                    {
                                                                        permission.label
                                                                    }
                                                                </p>
                                                                <p className="font-mono text-xs text-muted-foreground">
                                                                    {
                                                                        permission.name
                                                                    }
                                                                </p>
                                                            </div>
                                                        </label>
                                                    );
                                                },
                                            )}
                                        </div>
                                    </fieldset>
                                );
                            })}
                        </div>
                        <InputError message={errors.permissions} />
                    </div>

                    <div className="flex gap-3">
                        {!read_only && (
                            <Button type="submit" disabled={form.processing}>
                                {mode === 'create'
                                    ? 'Create role'
                                    : 'Save changes'}
                            </Button>
                        )}
                        <Button type="button" variant="outline" asChild>
                            <Link href="/admin/roles">
                                {read_only ? 'Back to roles' : 'Cancel'}
                            </Link>
                        </Button>
                    </div>
                </form>
            </main>
        </>
    );
}

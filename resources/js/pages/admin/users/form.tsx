import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type RoleOption = {
    id: number;
    name: string;
    label: string;
    description: string | null;
    has_admin_access: boolean;
};

type StaffUserData = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    role_ids: number[];
    is_self: boolean;
    is_last_active_admin: boolean;
};

type Props = {
    mode: 'create' | 'edit';
    staff_user: StaffUserData | null;
    roles: RoleOption[];
    actor_is_admin: boolean;
};

export default function AdminUserForm({ mode, staff_user, roles }: Props) {
    const form = useForm({
        name: staff_user?.name ?? '',
        email: staff_user?.email ?? '',
        phone: staff_user?.phone ?? '',
        password: '',
        password_confirmation: '',
        roles: staff_user?.role_ids ?? ([] as number[]),
        is_active: staff_user?.is_active ?? true,
    });

    const toggleRole = (roleId: number, checked: boolean) => {
        if (checked) {
            form.setData('roles', [
                ...form.data.roles.filter((id) => id !== roleId),
                roleId,
            ]);
        } else {
            form.setData(
                'roles',
                form.data.roles.filter((id) => id !== roleId),
            );
        }
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (mode === 'create') {
            form.post('/admin/users');
        } else if (staff_user) {
            form.put(`/admin/users/${staff_user.id}`);
        }
    };

    return (
        <>
            <Head
                title={
                    mode === 'create'
                        ? 'New staff user'
                        : `Edit ${staff_user?.name}`
                }
            />
            <main className="mx-auto w-full max-w-3xl space-y-6">
                <div>
                    <Link
                        href={
                            mode === 'edit' && staff_user
                                ? `/admin/users/${staff_user.id}`
                                : '/admin/users'
                        }
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        {mode === 'create'
                            ? 'Create staff user'
                            : `Edit ${staff_user?.name}`}
                    </h1>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-5 rounded-lg border p-6"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="name">Name</Label>
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                            <InputError message={form.errors.name} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="email">Email</Label>
                            <Input
                                id="email"
                                type="email"
                                value={form.data.email}
                                onChange={(e) =>
                                    form.setData('email', e.target.value)
                                }
                            />
                            {mode === 'edit' && (
                                <p className="text-xs text-muted-foreground">
                                    Changing email resets verification and sends
                                    a new verification link.
                                </p>
                            )}
                            <InputError message={form.errors.email} />
                        </div>

                        <div className="space-y-1.5 sm:col-span-2">
                            <Label htmlFor="phone">Phone (optional)</Label>
                            <Input
                                id="phone"
                                value={form.data.phone}
                                onChange={(e) =>
                                    form.setData('phone', e.target.value)
                                }
                            />
                            <InputError message={form.errors.phone} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="password">
                                Password{' '}
                                {mode === 'edit' && '(leave blank to keep)'}
                            </Label>
                            <Input
                                id="password"
                                type="password"
                                autoComplete="new-password"
                                value={form.data.password}
                                onChange={(e) =>
                                    form.setData('password', e.target.value)
                                }
                            />
                            <InputError message={form.errors.password} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="password_confirmation">
                                Confirm password
                            </Label>
                            <Input
                                id="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                value={form.data.password_confirmation}
                                onChange={(e) =>
                                    form.setData(
                                        'password_confirmation',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                    </div>

                    <fieldset className="space-y-2 border-t pt-4">
                        <legend className="text-sm font-medium">Roles</legend>
                        <p className="text-xs text-muted-foreground">
                            Assign at least one role granting admin panel
                            access.
                        </p>
                        <div className="grid gap-2 sm:grid-cols-2">
                            {roles.map((role) => {
                                const checked = form.data.roles.includes(
                                    role.id,
                                );
                                return (
                                    <label
                                        key={role.id}
                                        htmlFor={`role-${role.id}`}
                                        className="flex cursor-pointer items-start gap-2.5 rounded-md border p-3 text-sm hover:bg-muted/40"
                                    >
                                        <Checkbox
                                            id={`role-${role.id}`}
                                            checked={checked}
                                            onCheckedChange={(value) =>
                                                toggleRole(
                                                    role.id,
                                                    value === true,
                                                )
                                            }
                                            className="mt-0.5"
                                        />
                                        <div>
                                            <p className="font-medium">
                                                {role.label}
                                            </p>
                                            {role.description && (
                                                <p className="text-xs text-muted-foreground">
                                                    {role.description}
                                                </p>
                                            )}
                                            {!role.has_admin_access && (
                                                <p className="text-xs text-amber-600 dark:text-amber-400">
                                                    No admin access
                                                </p>
                                            )}
                                        </div>
                                    </label>
                                );
                            })}
                        </div>
                        <InputError message={form.errors.roles} />
                    </fieldset>

                    <div className="space-y-1 border-t pt-4">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="is_active"
                                checked={form.data.is_active}
                                disabled={
                                    staff_user?.is_self ||
                                    staff_user?.is_last_active_admin
                                }
                                onCheckedChange={(checked) =>
                                    form.setData('is_active', checked === true)
                                }
                            />
                            <Label htmlFor="is_active">Active</Label>
                        </div>
                        {(staff_user?.is_self ||
                            staff_user?.is_last_active_admin) && (
                            <p className="text-xs text-muted-foreground">
                                {staff_user.is_self
                                    ? 'You cannot deactivate your own account.'
                                    : 'The last active administrator cannot be deactivated.'}
                            </p>
                        )}
                        <InputError message={form.errors.is_active} />
                    </div>

                    <div className="flex gap-3">
                        <Button type="submit" disabled={form.processing}>
                            {mode === 'create'
                                ? 'Create staff user'
                                : 'Save changes'}
                        </Button>
                        <Button type="button" variant="outline" asChild>
                            <Link href="/admin/users">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </main>
        </>
    );
}

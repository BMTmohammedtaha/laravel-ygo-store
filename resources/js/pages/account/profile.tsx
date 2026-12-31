import { Form, Head, Link } from '@inertiajs/react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { InputError } from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { SeoHead } from '@/components/seo-head';

interface UserProfile {
    name: string;
    email: string;
    phone?: string | null;
    email_verified_at?: string | null;
}

interface ProfileProps {
    user: UserProfile;
    mustVerifyEmail: boolean;
    status?: string;
    meta: { title: string; description: string; noindex: boolean };
}

export default function Profile({
    user,
    mustVerifyEmail,
    status,
    meta,
}: ProfileProps) {
    return (
        <>
            <SeoHead title={meta.title} noindex={meta.noindex} />
            <Head title={meta.title} />
            <div className="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <header className="mb-8 space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {meta.title}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {meta.description}
                    </p>
                </header>

                <section className="mb-8 rounded-lg border p-5">
                    <h2 className="text-lg font-semibold">
                        Profile information
                    </h2>
                    <Form
                        action="/account/profile"
                        method="patch"
                        options={{ preserveScroll: true }}
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <Label htmlFor="name">Name</Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={user.name}
                                            required
                                            autoComplete="name"
                                            placeholder="Full name"
                                            disabled={processing}
                                        />
                                        <InputError
                                            className="mt-2"
                                            message={errors.name}
                                        />
                                    </div>
                                    <div>
                                        <Label htmlFor="email">Email</Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            name="email"
                                            defaultValue={user.email}
                                            required
                                            autoComplete="email"
                                            placeholder="Email address"
                                            disabled={processing}
                                        />
                                        <InputError
                                            className="mt-2"
                                            message={errors.email}
                                        />
                                    </div>
                                </div>

                                <div>
                                    <Label htmlFor="phone">
                                        Phone (optional)
                                    </Label>
                                    <Input
                                        id="phone"
                                        type="tel"
                                        name="phone"
                                        defaultValue={user.phone ?? ''}
                                        autoComplete="tel"
                                        placeholder="Phone number"
                                        disabled={processing}
                                    />
                                    <InputError
                                        className="mt-2"
                                        message={errors.phone}
                                    />
                                </div>

                                {mustVerifyEmail &&
                                    user.email_verified_at === null && (
                                        <div className="mt-4 rounded-lg bg-muted/50 p-4">
                                            <p className="text-sm text-muted-foreground">
                                                Your email address is
                                                unverified.{' '}
                                                <Link
                                                    href="/email/verification-notification"
                                                    as="button"
                                                    className="underline hover:no-underline"
                                                >
                                                    Click here to re-send the
                                                    verification email.
                                                </Link>
                                            </p>
                                            {status ===
                                                'verification-link-sent' && (
                                                <div className="mt-2 text-sm font-medium text-success">
                                                    A new verification link has
                                                    been sent to your email
                                                    address.
                                                </div>
                                            )}
                                        </div>
                                    )}

                                <div className="mt-4 flex gap-2">
                                    <Button type="submit" disabled={processing}>
                                        Save changes
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </section>

                <section className="mb-8 rounded-lg border p-5">
                    <h2 className="text-lg font-semibold">Password</h2>
                    <Form
                        action="/account/password"
                        method="patch"
                        options={{ preserveScroll: true }}
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <Label htmlFor="current_password">
                                            Current password
                                        </Label>
                                        <Input
                                            id="current_password"
                                            type="password"
                                            name="current_password"
                                            required
                                            autoComplete="current-password"
                                            disabled={processing}
                                        />
                                        <InputError
                                            className="mt-2"
                                            message={errors.current_password}
                                        />
                                    </div>
                                    <div>
                                        <Label htmlFor="password">
                                            New password
                                        </Label>
                                        <Input
                                            id="password"
                                            type="password"
                                            name="password"
                                            required
                                            autoComplete="new-password"
                                            disabled={processing}
                                        />
                                        <InputError
                                            className="mt-2"
                                            message={errors.password}
                                        />
                                    </div>
                                    <div>
                                        <Label htmlFor="password_confirmation">
                                            Confirm new password
                                        </Label>
                                        <Input
                                            id="password_confirmation"
                                            type="password"
                                            name="password_confirmation"
                                            required
                                            autoComplete="new-password"
                                            disabled={processing}
                                        />
                                        <InputError
                                            className="mt-2"
                                            message={
                                                errors.password_confirmation
                                            }
                                        />
                                    </div>
                                </div>
                                <div className="mt-4 flex gap-2">
                                    <Button type="submit" disabled={processing}>
                                        Update password
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>

                    <div className="mt-4">
                        <Link
                            href="/settings/security"
                            className="text-sm text-primary hover:underline"
                        >
                            Manage two-factor authentication & passkeys
                        </Link>
                    </div>
                </section>
            </div>
        </>
    );
}

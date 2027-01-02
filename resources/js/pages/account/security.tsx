import { Form, Head } from '@inertiajs/react';
import { LockKeyhole } from 'lucide-react';
import { useRef } from 'react';
import SecuritySection from '@/components/account/security-section';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
/* @chisel-passkeys */
import type { Props as ManagePasskeysProps } from '@/components/manage-passkeys';
import ManagePasskeys from '@/components/manage-passkeys';
/* @end-chisel-passkeys */
/* @chisel-2fa */
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import ManageTwoFactor from '@/components/manage-two-factor';
/* @end-chisel-2fa */

// oxfmt-ignore
type Props = {
    passwordRules: string;
} /* @chisel-passkeys */ & ManagePasskeysProps /* @end-chisel-passkeys */ /* @chisel-2fa */ &
    ManageTwoFactorProps; /* @end-chisel-2fa */

export default function Security(props: Props) {
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <>
            <Head title="Security settings" />

            <header className="mb-8 space-y-1">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Security settings
                </h1>
                <p className="text-sm text-muted-foreground">
                    Manage your password, two-factor authentication, and
                    passkeys.
                </p>
            </header>

            <div className="space-y-6">
                <SecuritySection
                    id="password"
                    icon={LockKeyhole}
                    title="Password"
                    description="Update the password you use to sign in to your account."
                >
                    <Form
                        action="/account/password"
                        method="patch"
                        options={{
                            preserveScroll: true,
                        }}
                        resetOnError={[
                            'password',
                            'password_confirmation',
                            'current_password',
                        ]}
                        resetOnSuccess
                        onError={(errors) => {
                            if (errors.password) {
                                passwordInput.current?.focus();
                            }

                            if (errors.current_password) {
                                currentPasswordInput.current?.focus();
                            }
                        }}
                        className="space-y-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="grid gap-2 md:col-span-2">
                                        <Label htmlFor="current_password">
                                            Current password
                                        </Label>

                                        <PasswordInput
                                            id="current_password"
                                            ref={currentPasswordInput}
                                            name="current_password"
                                            className="block w-full"
                                            autoComplete="current-password"
                                            placeholder="Enter your current password"
                                            required
                                            disabled={processing}
                                            aria-invalid={
                                                errors.current_password
                                                    ? true
                                                    : undefined
                                            }
                                        />

                                        <InputError
                                            message={errors.current_password}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="password">
                                            New password
                                        </Label>

                                        <PasswordInput
                                            id="password"
                                            ref={passwordInput}
                                            name="password"
                                            className="block w-full"
                                            autoComplete="new-password"
                                            placeholder="Enter a new password"
                                            passwordrules={props.passwordRules}
                                            required
                                            disabled={processing}
                                            aria-invalid={
                                                errors.password
                                                    ? true
                                                    : undefined
                                            }
                                        />

                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="password_confirmation">
                                            Confirm new password
                                        </Label>

                                        <PasswordInput
                                            id="password_confirmation"
                                            name="password_confirmation"
                                            className="block w-full"
                                            autoComplete="new-password"
                                            placeholder="Repeat the new password"
                                            passwordrules={props.passwordRules}
                                            required
                                            disabled={processing}
                                            aria-invalid={
                                                errors.password_confirmation
                                                    ? true
                                                    : undefined
                                            }
                                        />

                                        <InputError
                                            message={
                                                errors.password_confirmation
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="flex flex-col gap-3 border-t border-border pt-4 sm:flex-row sm:items-center sm:justify-between">
                                    <p className="text-xs text-muted-foreground">
                                        Use a long, unique password that you do
                                        not use on other sites.
                                    </p>

                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        data-test="update-password-button"
                                        className="sm:shrink-0"
                                    >
                                        {processing && <Spinner />}
                                        {processing
                                            ? 'Updating...'
                                            : 'Update password'}
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </SecuritySection>

                {/* @chisel-2fa */}
                <ManageTwoFactor
                    canManageTwoFactor={props.canManageTwoFactor}
                    requiresConfirmation={props.requiresConfirmation}
                    twoFactorEnabled={props.twoFactorEnabled}
                />
                {/* @end-chisel-2fa */}

                {/* @chisel-passkeys */}
                <ManagePasskeys
                    canManagePasskeys={props.canManagePasskeys}
                    passkeys={props.passkeys}
                />
                {/* @end-chisel-passkeys */}
            </div>
        </>
    );
}

Security.layout = {
    breadcrumbs: [
        {
            title: 'Security settings',
            href: '/account/security',
        },
    ],
};

import { router } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import SecuritySection from '@/components/account/security-section';
import PasskeyItem from '@/components/passkey-item';
import PasskeyRegistration from '@/components/passkey-register';
import { Badge } from '@/components/ui/badge';
import type { Passkey } from '@/types/auth';

export type Props = {
    canManagePasskeys?: boolean;
    passkeys?: Passkey[];
};

const EmptyState = () => {
    return (
        <div className="flex flex-col items-center px-6 py-10 text-center">
            <div className="flex size-11 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                <KeyRound className="size-5" aria-hidden="true" />
            </div>
            <p className="mt-3 text-sm font-medium">No passkeys yet</p>
            <p className="mt-1 max-w-sm text-sm text-muted-foreground">
                Add a passkey to sign in with your device instead of a password.
            </p>
        </div>
    );
};

export default function ManagePasskeys(props: Props) {
    const passkeys = props.passkeys ?? [];

    const handleDelete = (id: number, onError: () => void) => {
        router.delete(destroy.url(id), {
            preserveScroll: true,
            onError,
        });
    };

    const handleRegisterSuccess = () => {
        router.reload();
    };

    if (!(props.canManagePasskeys ?? false)) {
        return null;
    }

    return (
        <SecuritySection
            id="passkeys"
            icon={KeyRound}
            title="Passkeys"
            description="Sign in with your device's biometrics or screen lock instead of a password."
            status={
                <Badge variant="outline" className="text-muted-foreground">
                    {passkeys.length}{' '}
                    {passkeys.length === 1 ? 'passkey' : 'passkeys'}
                </Badge>
            }
        >
            <div className="space-y-4">
                <div className="overflow-hidden rounded-lg border border-border/80">
                    {passkeys.length > 0 ? (
                        <ul className="divide-y divide-border">
                            {passkeys.map((passkey) => (
                                <li key={passkey.id}>
                                    <PasskeyItem
                                        passkey={passkey}
                                        onDelete={handleDelete}
                                    />
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <EmptyState />
                    )}
                </div>

                <PasskeyRegistration onSuccess={handleRegisterSuccess} />
            </div>
        </SecuritySection>
    );
}

import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Provider = {
    enabled: boolean;
    client_id: string;
    has_secret: boolean;
    masked_secret: string;
    redirect_uri: string;
};
type Props = { providers: Record<string, Provider> };

function ProviderForm({ name, initial }: { name: string; initial: Provider }) {
    const form = useForm({
        enabled: initial.enabled,
        client_id: initial.client_id,
        client_secret: '',
    });
    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                form.patch(`/admin/settings/oauth/${name}`);
            }}
            className="space-y-3 rounded-lg border p-4"
        >
            <h2 className="text-lg font-semibold capitalize">{name}</h2>
            <label className="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    checked={form.data.enabled}
                    onChange={(event) =>
                        form.setData('enabled', event.target.checked)
                    }
                />{' '}
                Enabled
            </label>
            <div className="space-y-1">
                <Label htmlFor={`${name}-client`}>Client ID</Label>
                <Input
                    id={`${name}-client`}
                    value={form.data.client_id}
                    onChange={(event) =>
                        form.setData('client_id', event.target.value)
                    }
                />
                <p className="text-xs text-muted-foreground">
                    Callback URL: {initial.redirect_uri}
                </p>
            </div>
            <div className="space-y-1">
                <Label htmlFor={`${name}-secret`}>
                    Client secret{' '}
                    {initial.has_secret
                        ? `(${initial.masked_secret}; leave blank to keep)`
                        : ''}
                </Label>
                <Input
                    id={`${name}-secret`}
                    type="password"
                    autoComplete="new-password"
                    value={form.data.client_secret}
                    onChange={(event) =>
                        form.setData('client_secret', event.target.value)
                    }
                />
                <p className="text-xs text-destructive">
                    {form.errors.client_secret}
                </p>
            </div>
            <Button disabled={form.processing}>Save {name}</Button>
        </form>
    );
}

export default function OAuthSettings({ providers }: Props) {
    return (
        <>
            <Head title="Social sign-in settings" />
            <div className="mx-auto max-w-3xl space-y-6">
                <div>
                    <h1 className="text-2xl font-semibold">Social sign-in</h1>
                    <p className="text-sm text-muted-foreground">
                        Configure customer sign-in providers. Client secrets are
                        encrypted and never shown in full.
                    </p>
                </div>
                {Object.entries(providers).map(([name, provider]) => (
                    <ProviderForm key={name} name={name} initial={provider} />
                ))}
            </div>
        </>
    );
}

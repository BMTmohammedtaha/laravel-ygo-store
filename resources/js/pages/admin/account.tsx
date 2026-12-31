import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

type Props = {
    user: {
        name: string;
        email: string;
        phone: string | null;
        created_at: string | null;
        last_login_at: string | null;
    };
};

export default function AdminAccount({ user }: Props) {
    return (
        <main className="space-y-6">
            <Head title="Admin account" />
            <header className="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-semibold">Admin account</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Your staff account details and access to store
                        configuration.
                    </p>
                </div>
                <Button asChild variant="outline">
                    <Link href="/admin/settings">Store settings</Link>
                </Button>
            </header>
            <section className="max-w-2xl divide-y rounded-lg border">
                <AccountDetail label="Name" value={user.name} />
                <AccountDetail label="Email" value={user.email} />
                <AccountDetail
                    label="Phone"
                    value={user.phone || 'Not provided'}
                />
                <AccountDetail
                    label="Account created"
                    value={
                        user.created_at
                            ? new Date(user.created_at).toLocaleString()
                            : 'Unavailable'
                    }
                />
                <AccountDetail
                    label="Last login"
                    value={
                        user.last_login_at
                            ? new Date(user.last_login_at).toLocaleString()
                            : 'Not recorded'
                    }
                />
            </section>
        </main>
    );
}

function AccountDetail({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid gap-1 px-4 py-3 sm:grid-cols-[12rem_1fr] sm:items-center">
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="text-sm font-medium">{value}</dd>
        </div>
    );
}

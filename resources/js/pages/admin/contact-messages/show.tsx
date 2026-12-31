import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';

type Props = {
    message: {
        id: number;
        name: string;
        email: string;
        subject: string;
        message: string;
        status: string;
        read_at: string | null;
        created_at: string | null;
        user: { id: number; name: string; email: string } | null;
    };
};

export default function AdminContactMessageShow({ message }: Props) {
    const markRead = () => {
        router.post(
            `/admin/contact-messages/${message.id}/read`,
            {},
            { preserveScroll: true },
        );
    };

    const setStatus = (status: 'read' | 'replied') => {
        router.patch(
            `/admin/contact-messages/${message.id}`,
            { status },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={message.subject} />
            <main className="mx-auto w-full max-w-4xl space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href="/admin/contact-messages"
                            className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >
                            <ArrowLeft className="size-4" />
                            Back to inbox
                        </Link>
                        <div className="mt-2 flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold">
                                {message.subject}
                            </h1>
                            <StatusBadge status={message.status} />
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        {message.status === 'new' && (
                            <Button variant="outline" onClick={markRead}>
                                Mark as read
                            </Button>
                        )}
                        {message.status !== 'replied' && (
                            <Button onClick={() => setStatus('replied')}>
                                Mark as replied
                            </Button>
                        )}
                        {message.status === 'replied' && (
                            <Button
                                variant="outline"
                                onClick={() => setStatus('read')}
                            >
                                Move back to read
                            </Button>
                        )}
                    </div>
                </div>

                <section className="rounded-lg border p-6">
                    <dl className="grid gap-4 border-b pb-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                Sender
                            </dt>
                            <dd className="font-medium">{message.name}</dd>
                            <dd className="text-muted-foreground">
                                <a
                                    href={`mailto:${message.email}`}
                                    className="underline"
                                >
                                    {message.email}
                                </a>
                            </dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                Received
                            </dt>
                            <dd>
                                {message.created_at
                                    ? new Date(
                                          message.created_at,
                                      ).toLocaleString()
                                    : '—'}
                            </dd>
                            {message.read_at && (
                                <dd className="text-xs text-muted-foreground">
                                    Read{' '}
                                    {new Date(message.read_at).toLocaleString()}
                                </dd>
                            )}
                        </div>
                        {message.user && (
                            <div className="sm:col-span-2">
                                <dt className="text-xs text-muted-foreground">
                                    Linked account
                                </dt>
                                <dd>
                                    <Link
                                        href={`/admin/customers/${message.user.id}`}
                                        className="underline"
                                    >
                                        {message.user.name} (
                                        {message.user.email})
                                    </Link>
                                </dd>
                            </div>
                        )}
                    </dl>

                    <div className="pt-5 text-sm leading-relaxed whitespace-pre-wrap">
                        {message.message}
                    </div>
                </section>

                <p className="text-xs text-muted-foreground">
                    Reply directly using your email client (mailto link above),
                    then mark the message as replied to keep your inbox
                    organized.
                </p>
            </main>
        </>
    );
}

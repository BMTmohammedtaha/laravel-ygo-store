import { Head, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
type SetRow = {
    id: number;
    name: string;
    slug: string;
    code: string;
    release_date: string | null;
    description: string | null;
    total_cards: number;
    is_active: boolean;
    printings_count: number;
    image_path: string | null;
    image_thumb_path: string | null;
};
type FormData = {
    id: number | null;
    name: string;
    slug: string;
    code: string;
    release_date: string;
    description: string;
    total_cards: number;
    is_active: boolean;
};
const blank: FormData = {
    id: null,
    name: '',
    slug: '',
    code: '',
    release_date: '',
    description: '',
    total_cards: 0,
    is_active: true,
};
export default function CardSetsIndex({
    sets,
}: {
    sets: {
        data: SetRow[];
        links: { url: string | null; label: string; active: boolean }[];
    };
}) {
    const [deleteTarget, setDeleteTarget] = useState<SetRow | null>(null);
    const [syncing, setSyncing] = useState(false);
    const [syncMessage, setSyncMessage] = useState('');
    const { errors } = usePage().props as { errors?: Record<string, string> };
    return (
        <>
            <Head title="Card sets" />
            <main className="space-y-5">
                <header>
                    <h1 className="text-2xl font-semibold">Card sets</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Manage set identities and release information.
                    </p>
                </header>
                <section className="flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        disabled={syncing}
                        onClick={async () => {
                            setSyncing(true);
                            setSyncMessage('');
                            try {
                                const token =
                                    document.querySelector<HTMLMetaElement>(
                                        'meta[name="csrf-token"]',
                                    )?.content;
                                const response = await fetch(
                                    '/admin/card-sets/sync',
                                    {
                                        method: 'POST',
                                        headers: {
                                            Accept: 'application/json',
                                            ...(token
                                                ? { 'X-CSRF-TOKEN': token }
                                                : {}),
                                        },
                                    },
                                );
                                const result = await response.json();
                                if (!response.ok)
                                    throw new Error(
                                        result.message ?? 'Set sync failed.',
                                    );
                                setSyncMessage(
                                    `Synced ${result.synced} sets.${result.errors?.length ? ` ${result.errors.slice(0, 3).join(' ')}` : ''}`,
                                );
                                router.reload({ only: ['sets'] });
                            } catch (error) {
                                setSyncMessage(
                                    error instanceof Error
                                        ? error.message
                                        : 'Set sync failed.',
                                );
                            } finally {
                                setSyncing(false);
                            }
                        }}
                        className="rounded bg-primary px-3 py-2 text-sm text-primary-foreground disabled:opacity-60"
                    >
                        {syncing
                            ? 'Syncing official set catalog…'
                            : 'Sync official set catalog'}
                    </button>
                    {syncMessage && (
                        <p
                            role="status"
                            className="text-sm text-muted-foreground"
                        >
                            {syncMessage}
                        </p>
                    )}
                </section>
                <SetForm initial={blank} />
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[760px] text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="p-3">Image</th>
                                <th className="p-3">Set</th>
                                <th className="p-3">Code</th>
                                <th className="p-3">Release</th>
                                <th className="p-3">Cards</th>
                                <th className="p-3">Printings</th>
                                <th className="p-3"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {sets.data.map((set) => (
                                <tr key={set.id}>
                                    <td className="p-3">
                                        {set.image_path ? (
                                            <img
                                                src={`/storage/${set.image_path}`}
                                                alt={set.name}
                                                className="h-16 w-16 shrink-0 rounded border object-cover"
                                                loading="lazy"
                                            />
                                        ) : (
                                            <div
                                                role="img"
                                                aria-label={`No image for ${set.name}`}
                                                className="flex h-16 w-16 shrink-0 items-center justify-center rounded border bg-muted text-[10px] text-muted-foreground"
                                            >
                                                No image
                                            </div>
                                        )}
                                    </td>
                                    <td className="p-3">
                                        <SetForm
                                            initial={{
                                                ...set,
                                                id: set.id,
                                                release_date:
                                                    set.release_date?.slice(
                                                        0,
                                                        10,
                                                    ) ?? '',
                                                description:
                                                    set.description ?? '',
                                            }}
                                        />
                                    </td>
                                    <td className="p-3">{set.code}</td>
                                    <td className="p-3">
                                        {set.release_date ?? '—'}
                                    </td>
                                    <td className="p-3">{set.total_cards}</td>
                                    <td className="p-3">
                                        {set.printings_count}
                                    </td>
                                    <td className="p-3">
                                        <button
                                            className="text-destructive underline"
                                            onClick={() => setDeleteTarget(set)}
                                        >
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {sets.data.length === 0 && (
                        <p className="p-8 text-center text-sm text-muted-foreground">
                            No card sets yet.
                        </p>
                    )}
                </div>
                <nav className="flex gap-1">
                    {sets.links.map((link, index) => (
                        <button
                            key={index}
                            disabled={!link.url}
                            onClick={() => link.url && router.visit(link.url)}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                            className={`rounded border px-3 py-1 text-sm ${link.active ? 'bg-primary text-primary-foreground' : ''}`}
                        />
                    ))}
                </nav>
                <ConfirmDialog
                    open={deleteTarget !== null}
                    onOpenChange={(open) => !open && setDeleteTarget(null)}
                    title={`Delete ${deleteTarget?.name ?? 'card set'}?`}
                    description={
                        errors?.set ??
                        'This will also delete printings that are not used by products or decks.'
                    }
                    confirmLabel="Delete set"
                    destructive
                    onConfirm={() => {
                        if (!deleteTarget) return;
                        router.delete(`/admin/card-sets/${deleteTarget.slug}`, {
                            onSuccess: () => setDeleteTarget(null),
                        });
                    }}
                />
            </main>
        </>
    );
}
function SetForm({ initial }: { initial: FormData }) {
    const form = useForm<FormData>(initial);
    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (form.data.id) form.put(`/admin/card-sets/${form.data.slug}`);
        else form.post('/admin/card-sets');
    };
    return (
        <form
            onSubmit={submit}
            className={
                initial.id
                    ? 'grid gap-2 lg:grid-cols-5'
                    : 'grid gap-3 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-5'
            }
        >
            {(
                ['name', 'code', 'slug', 'release_date', 'total_cards'] as const
            ).map((key) => (
                <label key={key} className="text-xs capitalize">
                    {key.replace('_', ' ')}
                    <input
                        type={
                            key === 'release_date'
                                ? 'date'
                                : key === 'total_cards'
                                  ? 'number'
                                  : 'text'
                        }
                        value={String(form.data[key] ?? '')}
                        onChange={(event) =>
                            form.setData(
                                key,
                                key === 'total_cards'
                                    ? Number(event.target.value)
                                    : (event.target.value as never),
                            )
                        }
                        required={key === 'name' || key === 'code'}
                        className="mt-1 w-full rounded border bg-background px-2 py-2 text-sm"
                    />
                </label>
            ))}
            <button
                disabled={form.processing}
                className="rounded bg-primary px-3 py-2 text-sm text-primary-foreground"
            >
                {initial.id ? 'Save' : 'Add set'}
            </button>
        </form>
    );
}

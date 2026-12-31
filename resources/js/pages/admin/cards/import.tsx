import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
type ImportRow = {
    ulid: string;
    original_filename: string;
    status: string;
    total_rows: number;
    imported_rows: number;
    failed_rows: number;
};
export default function CardImport({
    imports,
}: {
    imports: { data: ImportRow[] };
}) {
    const form = useForm<{ file: File | null }>({ file: null });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/admin/card-imports', { forceFormData: true });
    };
    return (
        <>
            <Head title="Import cards" />
            <main className="space-y-5">
                <div>
                    <Link href="/admin/cards" className="text-sm underline">
                        ← Cards
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        Import cards and printings
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Upload CSV or JSON records with set, card and printing
                        fields. Existing set/card/printing identities are
                        reused.
                    </p>
                </div>
                <form
                    onSubmit={submit}
                    className="flex flex-wrap items-end gap-3 rounded-lg border p-4"
                >
                    <label className="min-w-60 text-sm">
                        CSV or JSON file
                        <input
                            required
                            type="file"
                            accept=".csv,.json,text/csv,application/json"
                            onChange={(event) =>
                                form.setData(
                                    'file',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            className="mt-1 block w-full text-sm"
                        />
                    </label>
                    <button
                        disabled={!form.data.file || form.processing}
                        className="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground"
                    >
                        {form.processing ? 'Uploading…' : 'Start import'}
                    </button>
                </form>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[600px] text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="p-3">File</th>
                                <th className="p-3">Status</th>
                                <th className="p-3">Rows</th>
                                <th className="p-3">Imported</th>
                                <th className="p-3">Failed</th>
                                <th className="p-3">Errors</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {imports.data.map((item) => (
                                <tr key={item.ulid}>
                                    <td className="p-3">
                                        {item.original_filename}
                                    </td>
                                    <td className="p-3 capitalize">
                                        {item.status}
                                    </td>
                                    <td className="p-3">{item.total_rows}</td>
                                    <td className="p-3">
                                        {item.imported_rows}
                                    </td>
                                    <td className="p-3">{item.failed_rows}</td>
                                    <td className="p-3">
                                        {item.failed_rows ? (
                                            <a
                                                className="underline"
                                                href={`/admin/imports/${item.ulid}/errors`}
                                            >
                                                Download
                                            </a>
                                        ) : (
                                            '—'
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </main>
        </>
    );
}

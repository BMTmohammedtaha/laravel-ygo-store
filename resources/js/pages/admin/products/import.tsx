import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
type ImportRow = {
    ulid: string;
    original_filename: string;
    status: string;
    total_rows: number;
    imported_rows: number;
    failed_rows: number;
    created_at: string;
    errors?: unknown[];
};
export default function ProductImport({
    imports,
}: {
    imports: {
        data: ImportRow[];
        links: { url: string | null; label: string; active: boolean }[];
    };
}) {
    const form = useForm<{ file: File | null }>({ file: null });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/admin/products/import', { forceFormData: true });
    };
    return (
        <>
            <Head title="Import products" />
            <main className="space-y-5">
                <div>
                    <Link href="/admin/products" className="text-sm underline">
                        ← Products
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        Import products
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Upload a UTF-8 CSV exported from the catalog. Price
                        values use major currency units. Type details use the
                        exported detail columns.
                    </p>
                </div>
                <form
                    onSubmit={submit}
                    className="flex flex-wrap items-end gap-3 rounded-lg border p-4"
                >
                    <label className="min-w-60 text-sm">
                        CSV file
                        <input
                            required
                            type="file"
                            accept=".csv,text/csv"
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
                        className="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground disabled:opacity-50"
                    >
                        {form.processing ? 'Uploading…' : 'Start import'}
                    </button>
                    {form.errors.file && (
                        <p className="w-full text-sm text-destructive">
                            {form.errors.file}
                        </p>
                    )}
                </form>
                <section className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[650px] text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="p-3">File</th>
                                <th className="p-3">Status</th>
                                <th className="p-3">Rows</th>
                                <th className="p-3">Imported</th>
                                <th className="p-3">Failed</th>
                                <th className="p-3">Created</th>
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
                                        {new Date(
                                            item.created_at,
                                        ).toLocaleString()}
                                    </td>
                                    <td className="p-3">
                                        {item.failed_rows > 0 ? (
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
                    {imports.data.length === 0 && (
                        <p className="p-8 text-center text-sm text-muted-foreground">
                            No imports yet.
                        </p>
                    )}
                </section>
                <div className="text-xs text-muted-foreground">
                    Import data is matched by SKU. Existing SKU type is
                    immutable; existing stock changes write inventory movements.
                    Errors do not roll back other valid rows.
                </div>
            </main>
        </>
    );
}

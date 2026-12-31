import { Head } from '@inertiajs/react';
type ImportRow = {
    ulid: string;
    type: string;
    original_filename: string;
    status: string;
    total_rows: number;
    imported_rows: number;
    failed_rows: number;
    created_at: string;
    user?: { name: string } | null;
};
export default function ImportsIndex({
    imports,
}: {
    imports: { data: ImportRow[] };
}) {
    return (
        <>
            <Head title="Imports" />
            <main className="space-y-5">
                <h1 className="text-2xl font-semibold">Import history</h1>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[700px] text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="p-3">Type</th>
                                <th className="p-3">File</th>
                                <th className="p-3">Status</th>
                                <th className="p-3">Imported</th>
                                <th className="p-3">Failed</th>
                                <th className="p-3">Started by</th>
                                <th className="p-3">Errors</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {imports.data.map((item) => (
                                <tr key={item.ulid}>
                                    <td className="p-3 capitalize">
                                        {item.type}
                                    </td>
                                    <td className="p-3">
                                        {item.original_filename}
                                    </td>
                                    <td className="p-3 capitalize">
                                        {item.status}
                                    </td>
                                    <td className="p-3">
                                        {item.imported_rows}/{item.total_rows}
                                    </td>
                                    <td className="p-3">{item.failed_rows}</td>
                                    <td className="p-3">
                                        {item.user?.name ?? '—'}
                                    </td>
                                    <td className="p-3">
                                        {item.failed_rows ? (
                                            <a
                                                className="underline"
                                                href={`/admin/imports/${item.ulid}/errors`}
                                            >
                                                Download CSV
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

import { Head, router, useForm } from '@inertiajs/react';
import { Plus, MapPin, Trash2 } from 'lucide-react';
import AddressCard from '@/components/address/card';
import { AddressFields, type AddressForm } from '@/components/address/fields';
import ConfirmDialog from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/store/empty-state';
import { SeoHead } from '@/components/seo-head';
import { useState } from 'react';

interface AddressView {
    id: number;
    label?: string | null;
    first_name: string;
    last_name: string;
    company?: string | null;
    phone?: string | null;
    line_1: string;
    line_2?: string | null;
    baladiya_id?: number | null;
    wilaya_code?: string | null;
    city: string;
    state?: string | null;
    postal_code: string;
    country: string;
    is_default_shipping: boolean;
    is_default_billing: boolean;
    formatted_lines?: string[];
}

interface AddressesIndexProps {
    addresses: AddressView[];
    meta: { title: string; description: string; noindex: boolean };
}

export default function AddressesIndex({
    addresses,
    meta,
}: AddressesIndexProps) {
    const [showCreate, setShowCreate] = useState(false);
    const [deleteTarget, setDeleteTarget] = useState<number | null>(null);
    const form = useForm<AddressForm>({
        label: '',
        first_name: '',
        last_name: '',
        company: '',
        phone: '',
        line_1: '',
        line_2: '',
        baladiya_id: '',
        wilaya_code: '',
        city: '',
        state: '',
        postal_code: '',
        country: 'US',
        save_address: false,
        is_default_shipping: false,
        is_default_billing: false,
    });

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/account/addresses', {
            onSuccess: () => {
                form.reset();
                setShowCreate(false);
            },
        });
    };

    const handleDelete = (id: number) => {
        setDeleteTarget(id);
    };

    return (
        <>
            <SeoHead title={meta.title} noindex={meta.noindex} />
            <Head title={meta.title} />
            <div className="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <header className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {meta.title}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {meta.description}
                        </p>
                    </div>
                    <Button onClick={() => setShowCreate(true)}>
                        <Plus className="mr-2 size-4" />
                        Add address
                    </Button>
                </header>

                {addresses.length === 0 && !showCreate && (
                    <EmptyState
                        icon={MapPin}
                        title="No addresses saved"
                        description="Add your first shipping or billing address."
                        action={
                            <Button onClick={() => setShowCreate(true)}>
                                Add address
                            </Button>
                        }
                    />
                )}

                {showCreate && (
                    <form
                        onSubmit={handleSubmit}
                        className="mb-8 rounded-lg border p-5"
                    >
                        <h2 className="mb-4 text-lg font-semibold">
                            Add address
                        </h2>
                        <AddressFields
                            value={form.data}
                            onChange={form.setData}
                            errors={form.errors}
                            prefix="address"
                            showSave
                            showDefaults
                        />
                        <div className="mt-4 flex gap-2">
                            <Button type="submit" disabled={form.processing}>
                                Save
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    form.reset();
                                    setShowCreate(false);
                                }}
                            >
                                Cancel
                            </Button>
                        </div>
                    </form>
                )}

                {addresses.length > 0 && (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {addresses.map((address) => (
                            <div
                                key={address.id}
                                className="rounded-lg border p-3"
                            >
                                <AddressCard address={address} />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="mt-3"
                                    onClick={() => handleDelete(address.id)}
                                >
                                    <Trash2 className="mr-2 size-4" /> Delete
                                </Button>
                            </div>
                        ))}
                    </div>
                )}

                <ConfirmDialog
                    open={deleteTarget !== null}
                    onOpenChange={(open) => {
                        if (!open) setDeleteTarget(null);
                    }}
                    title="Delete address"
                    description="Are you sure you want to delete this address?"
                    confirmLabel="Delete"
                    cancelLabel="Cancel"
                    destructive
                    onConfirm={() => {
                        if (deleteTarget === null) return;
                        router.delete(`/account/addresses/${deleteTarget}`, {
                            onSuccess: () => setDeleteTarget(null),
                        });
                    }}
                />
            </div>
        </>
    );
}

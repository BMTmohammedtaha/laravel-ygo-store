import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ShippingMethodData = {
    id: number;
    name: string;
    code: string;
    description: string | null;
    rate_input: string;
    free_over_input: string;
    is_active: boolean;
    sort_order: number;
};

type Props = {
    mode: 'create' | 'edit';
    method: ShippingMethodData | null;
    currency: string;
};

export default function AdminShippingMethodForm({
    mode,
    method,
    currency,
}: Props) {
    const form = useForm({
        name: method?.name ?? '',
        code: method?.code ?? '',
        description: method?.description ?? '',
        rate: method?.rate_input ?? '0.00',
        free_over: method?.free_over_input ?? '',
        is_active: method?.is_active ?? true,
        sort_order: method?.sort_order ?? 0,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (mode === 'create') {
            form.post('/admin/shipping-methods');
        } else if (method) {
            form.put(`/admin/shipping-methods/${method.id}`);
        }
    };

    return (
        <>
            <Head
                title={
                    mode === 'create'
                        ? 'New shipping method'
                        : `Edit ${method?.name}`
                }
            />
            <main className="mx-auto w-full max-w-2xl space-y-6">
                <div>
                    <Link
                        href="/admin/shipping-methods"
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to shipping methods
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        {mode === 'create'
                            ? 'Create shipping method'
                            : `Edit ${method?.name}`}
                    </h1>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-5 rounded-lg border p-6"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="name">Name</Label>
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                placeholder="Standard Shipping"
                            />
                            <InputError message={form.errors.name} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="code">Code (slug)</Label>
                            <Input
                                id="code"
                                value={form.data.code}
                                onChange={(e) =>
                                    form.setData(
                                        'code',
                                        e.target.value.toLowerCase(),
                                    )
                                }
                                placeholder="standard"
                                className="font-mono"
                            />
                            <InputError message={form.errors.code} />
                        </div>

                        <div className="space-y-1.5 sm:col-span-2">
                            <Label htmlFor="description">
                                Description (optional)
                            </Label>
                            <Input
                                id="description"
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                                placeholder="3–5 business days with tracking"
                            />
                            <InputError message={form.errors.description} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="rate">Rate ({currency})</Label>
                            <Input
                                id="rate"
                                type="number"
                                step="0.01"
                                min="0"
                                value={form.data.rate}
                                onChange={(e) =>
                                    form.setData('rate', e.target.value)
                                }
                            />
                            <InputError message={form.errors.rate} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="free_over">
                                Free over ({currency}, optional)
                            </Label>
                            <Input
                                id="free_over"
                                type="number"
                                step="0.01"
                                min="0"
                                value={form.data.free_over}
                                onChange={(e) =>
                                    form.setData('free_over', e.target.value)
                                }
                                placeholder="Never free if blank"
                            />
                            <InputError message={form.errors.free_over} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="sort_order">Sort order</Label>
                            <Input
                                id="sort_order"
                                type="number"
                                min="0"
                                value={form.data.sort_order}
                                onChange={(e) =>
                                    form.setData(
                                        'sort_order',
                                        Number(e.target.value),
                                    )
                                }
                            />
                            <InputError message={form.errors.sort_order} />
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="is_active"
                            checked={form.data.is_active}
                            onCheckedChange={(checked) =>
                                form.setData('is_active', checked === true)
                            }
                        />
                        <Label htmlFor="is_active">Active</Label>
                    </div>

                    <div className="flex gap-3">
                        <Button type="submit" disabled={form.processing}>
                            {mode === 'create'
                                ? 'Create method'
                                : 'Save changes'}
                        </Button>
                        <Button type="button" variant="outline" asChild>
                            <Link href="/admin/shipping-methods">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </main>
        </>
    );
}

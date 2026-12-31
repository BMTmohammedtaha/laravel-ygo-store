import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import {
    ProductPicker,
    type PickedProduct,
} from '@/components/admin/product-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type SectionData = {
    id: number;
    type: string;
    title: string | null;
    subtitle: string | null;
    config: { limit?: number; product_ids?: number[] };
    sort_order: number;
    is_active: boolean;
};

type Props = {
    mode: 'create' | 'edit';
    section: SectionData | null;
    selected_products: PickedProduct[];
    types: Record<string, string>;
};

export default function AdminHomepageSectionForm({
    mode,
    section,
    selected_products,
    types,
}: Props) {
    const [picked, setPicked] = useState<PickedProduct[]>(selected_products);
    const [limit, setLimit] = useState<string>(
        section?.config?.limit?.toString() ?? '8',
    );

    const form = useForm({
        type: section?.type ?? 'featured_products',
        title: section?.title ?? '',
        subtitle: section?.subtitle ?? '',
        sort_order: section?.sort_order ?? 0,
        is_active: section?.is_active ?? true,
        config: {} as { limit?: number | null; product_ids?: number[] },
    });

    const isCustom = form.data.type === 'custom_products';
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            config:
                data.type === 'custom_products'
                    ? { product_ids: picked.map((p) => p.id) }
                    : limit.trim() !== ''
                      ? { limit: Number(limit) }
                      : {},
        }));

        if (mode === 'create') {
            form.post('/admin/homepage-sections');
        } else if (section) {
            form.put(`/admin/homepage-sections/${section.id}`);
        }
    };

    return (
        <>
            <Head
                title={
                    mode === 'create'
                        ? 'New homepage section'
                        : 'Edit homepage section'
                }
            />
            <main className="mx-auto w-full max-w-3xl space-y-6">
                <div>
                    <Link
                        href="/admin/homepage-sections"
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to sections
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        {mode === 'create'
                            ? 'Create homepage section'
                            : 'Edit homepage section'}
                    </h1>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-5 rounded-lg border p-6"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5 sm:col-span-2">
                            <Label htmlFor="type">Section type</Label>
                            <select
                                id="type"
                                className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                                value={form.data.type}
                                onChange={(e) =>
                                    form.setData('type', e.target.value)
                                }
                            >
                                {Object.entries(types).map(([value, label]) => (
                                    <option key={value} value={value}>
                                        {label}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.type} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="title">Title</Label>
                            <Input
                                id="title"
                                value={form.data.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                                placeholder="Featured products"
                            />
                            <InputError message={errors.title} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="subtitle">Subtitle</Label>
                            <Input
                                id="subtitle"
                                value={form.data.subtitle}
                                onChange={(e) =>
                                    form.setData('subtitle', e.target.value)
                                }
                            />
                            <InputError message={errors.subtitle} />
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
                            <InputError message={errors.sort_order} />
                        </div>

                        {!isCustom && (
                            <div className="space-y-1.5">
                                <Label htmlFor="config-limit">
                                    Item limit (1–24)
                                </Label>
                                <Input
                                    id="config-limit"
                                    type="number"
                                    min="1"
                                    max="24"
                                    value={limit}
                                    onChange={(e) => setLimit(e.target.value)}
                                />
                                <InputError message={errors['config.limit']} />
                            </div>
                        )}
                    </div>

                    {isCustom && (
                        <div className="space-y-2 border-t pt-4">
                            <ProductPicker
                                label="Custom products"
                                selected={picked}
                                onChange={setPicked}
                                max={24}
                                allowReorder
                                helperText="Only active products are displayed on the storefront homepage."
                            />
                            <InputError
                                message={errors['config.product_ids']}
                            />
                        </div>
                    )}

                    <InputError message={errors.config} />

                    <div className="flex items-center gap-2 border-t pt-4">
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
                                ? 'Create section'
                                : 'Save changes'}
                        </Button>
                        <Button type="button" variant="outline" asChild>
                            <Link href="/admin/homepage-sections">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </main>
        </>
    );
}

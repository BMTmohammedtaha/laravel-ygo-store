import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import {
    CategoryMultiSelect,
    type CategoryOption,
} from '@/components/admin/category-multi-select';
import {
    ProductPicker,
    type PickedProduct,
} from '@/components/admin/product-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type CouponFormValues = {
    id?: number;
    code: string;
    description: string;
    type: string;
    value_input: string;
    min_order_input: string;
    max_discount_input: string;
    usage_limit: number | null;
    per_user_limit: number | null;
    scope: string;
    product_ids: number[];
    products: PickedProduct[];
    category_ids: number[];
    starts_at: string;
    expires_at: string;
    is_active: boolean;
};

type Props = {
    mode: 'create' | 'edit';
    coupon?: CouponFormValues;
    types: Record<string, string>;
    scopes: Record<string, string>;
    categories: CategoryOption[];
};

export function CouponForm({ mode, coupon, types, scopes, categories }: Props) {
    const [selectedProducts, setSelectedProducts] = useState<PickedProduct[]>(
        coupon?.products ?? [],
    );

    const form = useForm({
        code: coupon?.code ?? '',
        description: coupon?.description ?? '',
        type: coupon?.type ?? 'percentage',
        value: coupon?.value_input ?? '',
        min_order: coupon?.min_order_input ?? '',
        max_discount: coupon?.max_discount_input ?? '',
        usage_limit: coupon?.usage_limit?.toString() ?? '',
        per_user_limit:
            mode === 'create'
                ? '1'
                : (coupon?.per_user_limit?.toString() ?? ''),
        scope: coupon?.scope ?? 'all',
        product_ids: coupon?.product_ids ?? ([] as number[]),
        category_ids: coupon?.category_ids ?? ([] as number[]),
        starts_at: coupon?.starts_at ?? '',
        expires_at: coupon?.expires_at ?? '',
        is_active: coupon?.is_active ?? true,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (mode === 'create') {
            form.post('/admin/coupons');
        } else if (coupon?.id) {
            form.put(`/admin/coupons/${coupon.id}`);
        }
    };

    return (
        <form onSubmit={submit} className="space-y-6 rounded-lg border p-6">
            <div className="grid gap-4 sm:grid-cols-2">
                <div className="space-y-1.5">
                    <Label htmlFor="code">Code</Label>
                    <Input
                        id="code"
                        value={form.data.code}
                        onChange={(e) =>
                            form.setData('code', e.target.value.toUpperCase())
                        }
                        placeholder="DUELIST10"
                        className="font-mono uppercase"
                    />
                    <InputError message={form.errors.code} />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="description">Description</Label>
                    <Input
                        id="description"
                        value={form.data.description}
                        onChange={(e) =>
                            form.setData('description', e.target.value)
                        }
                        placeholder="10% off eligible items"
                    />
                    <InputError message={form.errors.description} />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="type">Discount type</Label>
                    <select
                        id="type"
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        value={form.data.type}
                        onChange={(e) => form.setData('type', e.target.value)}
                    >
                        {Object.entries(types).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </select>
                    <InputError message={form.errors.type} />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="value">
                        {form.data.type === 'percentage'
                            ? 'Percent off (0.01–100)'
                            : 'Fixed discount amount'}
                    </Label>
                    <Input
                        id="value"
                        type="number"
                        step="0.01"
                        min="0.01"
                        max={
                            form.data.type === 'percentage' ? '100' : undefined
                        }
                        value={form.data.value}
                        onChange={(e) => form.setData('value', e.target.value)}
                        placeholder={
                            form.data.type === 'percentage' ? '10.00' : '5.00'
                        }
                    />
                    <InputError message={form.errors.value} />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="min_order">Minimum order (optional)</Label>
                    <Input
                        id="min_order"
                        type="number"
                        step="0.01"
                        min="0"
                        value={form.data.min_order}
                        onChange={(e) =>
                            form.setData('min_order', e.target.value)
                        }
                        placeholder="25.00"
                    />
                    <InputError message={form.errors.min_order} />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="max_discount">
                        Maximum discount (optional)
                    </Label>
                    <Input
                        id="max_discount"
                        type="number"
                        step="0.01"
                        min="0.01"
                        value={form.data.max_discount}
                        onChange={(e) =>
                            form.setData('max_discount', e.target.value)
                        }
                        placeholder="50.00"
                    />
                    <InputError message={form.errors.max_discount} />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="usage_limit">
                        Total usage limit (blank = unlimited)
                    </Label>
                    <Input
                        id="usage_limit"
                        type="number"
                        min="1"
                        step="1"
                        value={form.data.usage_limit}
                        onChange={(e) =>
                            form.setData('usage_limit', e.target.value)
                        }
                    />
                    <InputError message={form.errors.usage_limit} />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="per_user_limit">
                        Per-user limit (blank = unlimited)
                    </Label>
                    <Input
                        id="per_user_limit"
                        type="number"
                        min="1"
                        step="1"
                        value={form.data.per_user_limit}
                        onChange={(e) =>
                            form.setData('per_user_limit', e.target.value)
                        }
                    />
                    <InputError message={form.errors.per_user_limit} />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="starts_at">Starts at (optional)</Label>
                    <Input
                        id="starts_at"
                        type="datetime-local"
                        value={form.data.starts_at}
                        onChange={(e) =>
                            form.setData('starts_at', e.target.value)
                        }
                    />
                    <InputError message={form.errors.starts_at} />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="expires_at">Expires at (optional)</Label>
                    <Input
                        id="expires_at"
                        type="datetime-local"
                        value={form.data.expires_at}
                        onChange={(e) =>
                            form.setData('expires_at', e.target.value)
                        }
                    />
                    <InputError message={form.errors.expires_at} />
                </div>
            </div>

            <div className="space-y-4 border-t pt-4">
                <div className="space-y-1.5 sm:max-w-xs">
                    <Label htmlFor="scope">Eligibility scope</Label>
                    <select
                        id="scope"
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        value={form.data.scope}
                        onChange={(e) => form.setData('scope', e.target.value)}
                    >
                        {Object.entries(scopes).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </select>
                    <InputError message={form.errors.scope} />
                </div>

                {form.data.scope === 'products' && (
                    <div>
                        <ProductPicker
                            label="Eligible products"
                            selected={selectedProducts}
                            max={100}
                            onChange={(items) => {
                                setSelectedProducts(items);
                                form.setData(
                                    'product_ids',
                                    items.map((p) => p.id),
                                );
                            }}
                        />
                        <InputError message={form.errors.product_ids} />
                    </div>
                )}

                {form.data.scope === 'categories' && (
                    <div>
                        <CategoryMultiSelect
                            categories={categories}
                            selectedIds={form.data.category_ids}
                            onChange={(ids) =>
                                form.setData('category_ids', ids)
                            }
                        />
                        <InputError message={form.errors.category_ids} />
                    </div>
                )}
            </div>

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

            <div className="flex flex-wrap items-center gap-3">
                <Button type="submit" disabled={form.processing}>
                    {mode === 'create' ? 'Create coupon' : 'Save changes'}
                </Button>
                <Button type="button" variant="outline" asChild>
                    <Link
                        href={
                            mode === 'edit' && coupon?.id
                                ? `/admin/coupons/${coupon.id}`
                                : '/admin/coupons'
                        }
                    >
                        Cancel
                    </Link>
                </Button>
            </div>
        </form>
    );
}

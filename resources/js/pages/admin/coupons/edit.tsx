import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { CategoryOption } from '@/components/admin/category-multi-select';
import { CouponForm, type CouponFormValues } from './form';

type UsageSummary = {
    valid_count: number;
    remaining: number | null;
    total_discount_formatted: string;
};

type Props = {
    coupon: CouponFormValues & { id: number; code: string };
    usage: UsageSummary;
    types: Record<string, string>;
    scopes: Record<string, string>;
    categories: CategoryOption[];
};

export default function AdminCouponEdit({
    coupon,
    usage,
    types,
    scopes,
    categories,
}: Props) {
    return (
        <>
            <Head title={`Edit ${coupon.code}`} />
            <main className="mx-auto w-full max-w-4xl space-y-6">
                <div>
                    <Link
                        href={`/admin/coupons/${coupon.id}`}
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to coupon
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        Edit coupon{' '}
                        <span className="font-mono">{coupon.code}</span>
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {usage.valid_count} valid uses ·{' '}
                        {usage.total_discount_formatted} discounted
                        {usage.remaining !== null
                            ? ` · ${usage.remaining} remaining`
                            : ''}
                    </p>
                </div>

                <CouponForm
                    mode="edit"
                    coupon={coupon}
                    types={types}
                    scopes={scopes}
                    categories={categories}
                />
            </main>
        </>
    );
}

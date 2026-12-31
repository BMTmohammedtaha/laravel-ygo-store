import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { CategoryOption } from '@/components/admin/category-multi-select';
import { CouponForm } from './form';

type Props = {
    types: Record<string, string>;
    scopes: Record<string, string>;
    categories: CategoryOption[];
};

export default function AdminCouponCreate({
    types,
    scopes,
    categories,
}: Props) {
    return (
        <>
            <Head title="New coupon" />
            <main className="mx-auto w-full max-w-4xl space-y-6">
                <div>
                    <Link
                        href="/admin/coupons"
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to coupons
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        Create coupon
                    </h1>
                </div>

                <CouponForm
                    mode="create"
                    types={types}
                    scopes={scopes}
                    categories={categories}
                />
            </main>
        </>
    );
}

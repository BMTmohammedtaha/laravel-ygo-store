import { usePage } from '@inertiajs/react';
import type { CartSummary } from '@/types/cart';

export function useCart(): CartSummary {
    const { cart } = usePage().props;

    return {
        count: cart?.count ?? 0,
    };
}

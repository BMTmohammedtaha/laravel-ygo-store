import { render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import CartShow from '@/pages/cart/show';
import type { CartItem, CartPayload } from '@/types/cart';

const state = vi.hoisted(() => ({
    user: { id: 1 } as { id: number } | null,
}));

vi.mock('@inertiajs/react', async () => {
    const { forwardRef } = await import('react');

    const Link = forwardRef<
        HTMLAnchorElement,
        { href: string; children?: React.ReactNode; className?: string }
    >(function MockLink({ href, children, ...props }, ref) {
        return (
            <a ref={ref} href={href} {...props}>
                {children}
            </a>
        );
    });

    return {
        Head: () => null,
        Link,
        router: { delete: vi.fn() },
        useForm: () => ({
            data: { quantity: 1 },
            setData: vi.fn(),
            patch: vi.fn(),
            processing: false,
            errors: {},
        }),
        usePage: () => ({
            props: { auth: { user: state.user }, locale: 'en' },
        }),
    };
});

const item: CartItem = {
    id: 1,
    product_id: 10,
    ulid: 'product-1',
    name: 'Blue-Eyes White Dragon',
    url: '/products/blue-eyes',
    image: null,
    image_path: null,
    image_alt: null,
    type: 'single',
    badges: ['near_mint'],
    quantity: 2,
    max_quantity: 5,
    stock_quantity: 5,
    unit_price_cents: 150000,
    unit_price_formatted: 'DZD 1,500.00',
    line_total_cents: 300000,
    line_total_formatted: 'DZD 3,000.00',
    price_changed: false,
    previous_price_cents: null,
    previous_price_formatted: null,
    availability: 'ok',
    availability_message: null,
};

const cart: CartPayload = {
    items: [item],
    subtotal_cents: 300000,
    subtotal_formatted: 'DZD 3,000.00',
    item_count: 2,
    count: 2,
    line_count: 1,
    currency: 'DZD',
    has_issues: false,
    has_blocking_issues: false,
};

describe('CartShow', () => {
    beforeEach(() => {
        state.user = { id: 1 };
    });

    it('links to checkout when every cart item can be purchased', () => {
        render(<CartShow cart={cart} />);

        expect(
            screen.getByRole('link', { name: 'Proceed to checkout' }),
        ).toHaveAttribute('href', '/checkout');
    });

    it('disables checkout when the cart has blocking issues', () => {
        render(<CartShow cart={{ ...cart, has_blocking_issues: true }} />);

        expect(
            screen.queryByRole('link', { name: 'Proceed to checkout' }),
        ).not.toBeInTheDocument();
        expect(
            screen.getByRole('button', { name: 'Proceed to checkout' }),
        ).toBeDisabled();
        expect(
            screen.getByText(
                'Resolve the item issues in your cart to continue to checkout.',
            ),
        ).toBeInTheDocument();
    });

    it('tells guests that signing in is required for checkout', () => {
        state.user = null;
        render(<CartShow cart={cart} />);

        expect(
            screen.getByRole('link', { name: 'Proceed to checkout' }),
        ).toHaveAttribute('href', '/checkout');
        expect(
            screen.getByText(
                'You will be asked to sign in to complete your order.',
            ),
        ).toBeInTheDocument();
    });
});

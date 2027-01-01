import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactNode } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import CheckoutShow from '../../resources/js/pages/storefront/checkout';

const { routerPostMock } = vi.hoisted(() => ({
    routerPostMock: vi.fn(),
}));

vi.mock('@inertiajs/react', async () => {
    const React = await import('react');

    type FormData = Record<string, unknown>;

    return {
        Head: () => null,
        Link: ({
            children,
            ...props
        }: {
            children?: ReactNode;
            href?: string;
        }) => React.createElement('a', props, children),
        router: {
            post: routerPostMock,
            get: vi.fn(),
            delete: vi.fn(),
        },
        useForm: (initialData: FormData) => {
            const [data, setDataState] = React.useState(initialData);

            return {
                data,
                errors: {},
                processing: false,
                setData: (
                    key: string | ((data: FormData) => FormData),
                    value?: unknown,
                ) => {
                    if (typeof key === 'function') {
                        setDataState((previous) => key(previous));
                    } else {
                        setDataState((previous) => ({
                            ...previous,
                            [key]: value,
                        }));
                    }
                },
                post: vi.fn(),
                delete: vi.fn(),
            };
        },
    };
});

const quote = {
    subtotal_cents: 1000,
    discount_total_cents: 0,
    discounted_merchandise_cents: 1000,
    shipping_total_cents: 0,
    shipping_is_free: false,
    tax_total_cents: 0,
    tax_enabled: false,
    tax_inclusive: false,
    grand_total_cents: 1000,
    currency: 'DZD',
    subtotal_formatted: '10 DA',
    discount_total_formatted: '0 DA',
    shipping_total_formatted: '0 DA',
    tax_total_formatted: '0 DA',
    grand_total_formatted: '10 DA',
    coupon: null,
};

const cart = {
    items: [
        {
            id: 1,
            product_id: 1,
            ulid: null,
            name: 'Test product',
            url: null,
            image: null,
            image_path: null,
            image_alt: null,
            type: null,
            badges: [],
            quantity: 1,
            max_quantity: 5,
            stock_quantity: 5,
            unit_price_cents: 1000,
            unit_price_formatted: '10 DA',
            line_total_cents: 1000,
            line_total_formatted: '10 DA',
            price_changed: false,
            previous_price_cents: null,
            previous_price_formatted: null,
            availability: 'ok' as const,
            availability_message: null,
        },
    ],
    subtotal_cents: 1000,
    subtotal_formatted: '10 DA',
    item_count: 1,
    count: 1,
    line_count: 1,
    currency: 'DZD',
    has_issues: false,
    has_blocking_issues: false,
};

const shippingMethod = {
    id: 1,
    name: 'ZR Express Home Delivery',
    code: 'zr-express',
    description: 'Live rate',
    rate_cents: 0,
    free_over_cents: null,
    rate_formatted: '0 DA',
    free_over_formatted: null,
};

function address(baladiyaId: number | null) {
    return {
        id: 10,
        label: 'Home',
        first_name: 'Test',
        last_name: 'User',
        company: null,
        phone: null,
        line_1: '1 Main St',
        line_2: null,
        city: 'Algiers',
        state: null,
        baladiya_id: baladiyaId,
        wilaya_code: '16',
        postal_code: '16000',
        country: 'DZ',
        is_default_shipping: true,
        is_default_billing: true,
    };
}

function renderCheckout(addresses: ReturnType<typeof address>[] = []) {
    render(
        <CheckoutShow
            addresses={addresses}
            shippingMethods={[shippingMethod]}
            paymentMethods={[
                { key: 'manual', name: 'Manual', instructions: null },
            ]}
            coupon={null}
            quote={quote}
            cart={cart}
            user={{ name: 'Test User', email: 'test@example.com' }}
            selectedShippingMethodId={shippingMethod.id}
            zrExpressQuote={null}
        />,
    );
}

describe('CheckoutShow ZR Express quote calculation', () => {
    beforeEach(() => {
        routerPostMock.mockReset();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('auto-calculates a quote when the checkout loads with a saved address', async () => {
        vi.stubGlobal('fetch', vi.fn());

        renderCheckout([address(5)]);

        await waitFor(
            () => {
                expect(routerPostMock).toHaveBeenCalledWith(
                    '/checkout/zr-express-quote',
                    {
                        shipping_method_id: shippingMethod.id,
                        shipping_address_id: 10,
                        baladiya_id: null,
                    },
                    expect.objectContaining({
                        preserveScroll: true,
                        preserveState: true,
                    }),
                );
            },
            { timeout: 1500 },
        );
    });

    it('auto-calculates a quote after selecting a new wilaya and baladiya', async () => {
        const user = userEvent.setup();
        const fetchMock = vi.fn(async (input: string | URL | Request) => {
            const url =
                typeof input === 'string'
                    ? input
                    : input instanceof URL
                      ? input.toString()
                      : input.url;

            if (url === '/locations/wilayas') {
                return {
                    json: async () => ({
                        data: [{ id: 1, code: '16', name_fr: 'Alger' }],
                    }),
                } as Response;
            }

            if (url === '/locations/wilayas/1/baladiyas') {
                return {
                    json: async () => ({
                        data: [
                            {
                                id: 5,
                                name_fr: 'Test Commune',
                                name_ar: null,
                            },
                        ],
                    }),
                } as Response;
            }

            return {
                json: async () => ({ data: [] }),
            } as Response;
        });
        vi.stubGlobal('fetch', fetchMock);

        renderCheckout([]);

        const wilayaSelect = await screen.findByLabelText(/Wilaya/);
        await user.selectOptions(wilayaSelect, '16');

        const baladiyaSelect = screen.getByLabelText(/Baladiya/);
        await waitFor(() => expect(baladiyaSelect).not.toBeDisabled());
        await user.selectOptions(baladiyaSelect, '5');

        await waitFor(
            () => {
                expect(routerPostMock).toHaveBeenCalledWith(
                    '/checkout/zr-express-quote',
                    {
                        shipping_method_id: shippingMethod.id,
                        shipping_address_id: null,
                        baladiya_id: 5,
                    },
                    expect.objectContaining({
                        preserveScroll: true,
                        preserveState: true,
                    }),
                );
            },
            { timeout: 1500 },
        );
    });
});

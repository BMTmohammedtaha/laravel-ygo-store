export type CartSummary = {
    count: number;
};

export type CartItemAvailability = 'ok' | 'insufficient_stock' | 'unavailable';

export type CartItem = {
    id: number;
    product_id: number;
    ulid: string | null;
    name: string;
    url: string | null;
    image: string | null;
    image_path: string | null;
    image_alt: string | null;
    type: string | null;
    badges: string[];
    quantity: number;
    max_quantity: number;
    stock_quantity: number;
    unit_price_cents: number;
    unit_price_formatted: string;
    line_total_cents: number;
    line_total_formatted: string;
    price_changed: boolean;
    previous_price_cents: number | null;
    previous_price_formatted: string | null;
    availability: CartItemAvailability;
    availability_message: string | null;
};

export type CartPayload = {
    items: CartItem[];
    subtotal_cents: number;
    subtotal_formatted: string;
    item_count: number;
    count: number;
    line_count: number;
    currency: string;
    has_issues: boolean;
    has_blocking_issues: boolean;
};

export type WishlistItem = {
    id: number;
    product_id: number;
    ulid: string | null;
    name: string;
    url: string | null;
    image_path: string | null;
    type: string | null;
    badges: string[];
    price_cents: number | null;
    price_formatted: string | null;
    stock_quantity: number;
    availability: 'available' | 'out_of_stock' | 'unavailable';
    available: boolean;
    unavailable: boolean;
    can_add_to_cart: boolean;
};

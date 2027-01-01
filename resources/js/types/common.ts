export type StoreCurrency = {
    code: string;
    symbol: string;
    locale: string;
};

export type StoreTaxSettings = {
    enabled: boolean;
    rate_bps: number;
    prices_include_tax: boolean;
    apply_to_shipping: boolean;
};

export type StoreSettings = {
    name: string;
    email: string;
    phone: string;
    address: string;
    contact_recipient: string;
    default_locale?: string;
    currency: StoreCurrency;
    tax: StoreTaxSettings;
};

export type LocaleOption = {
    code: 'en' | 'fr' | 'ar';
    label: string;
    native_label: string;
    direction: 'ltr' | 'rtl';
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginator<T = unknown> = {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page?: number;
};

export type AdminNavItem = {
    title: string;
    href: string;
    icon: string;
};

export type AdminNavGroup = {
    label: string;
    items: AdminNavItem[];
};

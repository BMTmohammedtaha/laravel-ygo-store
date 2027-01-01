import { Head, Link, router, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';
import type { TranslationKey } from '@/i18n/catalogs';

type Props = {
    allowed_groups: string[];
    active_group: string;
    values: {
        general?: {
            store_name: string;
            store_email: string;
            store_phone: string;
            store_address: string;
            store_contact_recipient: string;
            inventory_low_stock_threshold: number;
            default_locale: string;
        };
        currency?: {
            currency_code: string;
            currency_symbol: string;
            currency_locale: string;
        };
        tax?: {
            tax_enabled: boolean;
            tax_rate_percent: string;
            tax_prices_include_tax: boolean;
            tax_apply_to_shipping: boolean;
        };
        checkout?: {
            orders_unpaid_expiry_hours: number;
        };
        notifications?: {
            notifications_admin_email: string;
            notifications_low_stock_enabled: boolean;
        };
        payments?: {
            payments_manual_instructions: string;
        };
        zr_express?: { configured: boolean };
        shipping?: {
            free_wilaya_ids: string;
            store_wilaya_id: number | null;
            wilayas: { id: number; label: string }[];
        };
    };
    can_manage_payment_methods: boolean;
    can_manage_settings: boolean;
};

const groupLabels: Record<string, string> = {
    general: 'settings.general',
    currency: 'settings.currency',
    tax: 'settings.tax',
    checkout: 'settings.checkout',
    notifications: 'settings.notifications',
    payments: 'settings.payments',
    zr_express: 'settings.zr_express',
    shipping: 'checkout.shipping',
};

function ShippingTab({
    initial,
}: {
    initial: NonNullable<Props['values']['shipping']>;
}) {
    const t = useT();
    const form = useForm({
        group: 'shipping',
        free_wilaya_ids: initial.free_wilaya_ids,
        store_wilaya_id: initial.store_wilaya_id ?? ('' as number | ''),
    });
    const selectedWilayas = new Set(
        form.data.free_wilaya_ids
            .split(',')
            .map((id) => id.trim())
            .filter(Boolean),
    );
    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                form.patch('/admin/settings');
            }}
            className="space-y-4"
        >
            <fieldset className="space-y-2">
                <legend className="text-sm font-medium">
                    {t('settings.free_shipping_wilayas')}
                </legend>
                <div className="grid max-h-64 gap-2 overflow-auto rounded-md border p-3 sm:grid-cols-2">
                    {initial.wilayas.map((wilaya) => (
                        <label
                            key={wilaya.id}
                            className="flex items-center gap-2 text-sm"
                        >
                            <Checkbox
                                checked={selectedWilayas.has(String(wilaya.id))}
                                onCheckedChange={(checked) => {
                                    const next = new Set(selectedWilayas);
                                    if (checked === true)
                                        next.add(String(wilaya.id));
                                    else next.delete(String(wilaya.id));
                                    form.setData(
                                        'free_wilaya_ids',
                                        [...next].join(','),
                                    );
                                }}
                            />
                            {wilaya.label}
                        </label>
                    ))}
                </div>
                <InputError message={form.errors.free_wilaya_ids} />
            </fieldset>
            <div className="space-y-1.5">
                <Label htmlFor="store_wilaya_id">
                    {t('settings.store_origin_wilaya')}
                </Label>
                <select
                    id="store_wilaya_id"
                    className="h-10 w-full rounded-md border bg-background px-3 text-sm"
                    value={form.data.store_wilaya_id}
                    onChange={(event) =>
                        form.setData(
                            'store_wilaya_id',
                            event.target.value === ''
                                ? ''
                                : Number(event.target.value),
                        )
                    }
                >
                    <option value="">{t('settings.not_configured')}</option>
                    {initial.wilayas.map((wilaya) => (
                        <option key={wilaya.id} value={wilaya.id}>
                            {wilaya.label}
                        </option>
                    ))}
                </select>
                <InputError message={form.errors.store_wilaya_id} />
            </div>
            <Button type="submit" disabled={form.processing}>
                {t('settings.save_shipping')}
            </Button>
        </form>
    );
}

function GeneralTab({
    initial,
}: {
    initial: NonNullable<Props['values']['general']>;
}) {
    const t = useT();
    const form = useForm({ group: 'general', ...initial });
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                form.patch('/admin/settings');
            }}
            className="space-y-4"
        >
            <div className="grid gap-4 sm:grid-cols-2">
                <div className="space-y-1.5">
                    <Label htmlFor="store_name">Store name</Label>
                    <Input
                        id="store_name"
                        value={form.data.store_name}
                        onChange={(e) =>
                            form.setData('store_name', e.target.value)
                        }
                    />
                    <InputError message={form.errors.store_name} />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="store_email">Store email</Label>
                    <Input
                        id="store_email"
                        type="email"
                        value={form.data.store_email}
                        onChange={(e) =>
                            form.setData('store_email', e.target.value)
                        }
                    />
                    <InputError message={form.errors.store_email} />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="store_phone">Phone</Label>
                    <Input
                        id="store_phone"
                        value={form.data.store_phone}
                        onChange={(e) =>
                            form.setData('store_phone', e.target.value)
                        }
                    />
                    <InputError message={form.errors.store_phone} />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="store_contact_recipient">
                        Contact form recipient email
                    </Label>
                    <Input
                        id="store_contact_recipient"
                        type="email"
                        value={form.data.store_contact_recipient}
                        onChange={(e) =>
                            form.setData(
                                'store_contact_recipient',
                                e.target.value,
                            )
                        }
                        placeholder="Falls back to store email"
                    />
                    <InputError message={form.errors.store_contact_recipient} />
                </div>
                <div className="space-y-1.5 sm:col-span-2">
                    <Label htmlFor="store_address">Address</Label>
                    <textarea
                        id="store_address"
                        rows={3}
                        className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        value={form.data.store_address}
                        onChange={(e) =>
                            form.setData('store_address', e.target.value)
                        }
                    />
                    <InputError message={form.errors.store_address} />
                </div>
                <div className="space-y-1.5 sm:max-w-xs">
                    <Label htmlFor="inventory_low_stock_threshold">
                        Global low-stock threshold
                    </Label>
                    <Input
                        id="inventory_low_stock_threshold"
                        type="number"
                        min="0"
                        max="10000"
                        value={form.data.inventory_low_stock_threshold}
                        onChange={(e) =>
                            form.setData(
                                'inventory_low_stock_threshold',
                                Number(e.target.value),
                            )
                        }
                    />
                    <p className="text-xs text-muted-foreground">
                        Used when a product has no custom low-stock threshold.
                    </p>
                    <InputError
                        message={form.errors.inventory_low_stock_threshold}
                    />
                </div>
                <div className="space-y-1.5 sm:max-w-xs">
                    <Label htmlFor="default_locale">
                        {t('settings.default_language')}
                    </Label>
                    <select
                        id="default_locale"
                        value={form.data.default_locale}
                        onChange={(event) =>
                            form.setData('default_locale', event.target.value)
                        }
                        className="h-10 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="en">English</option>
                        <option value="fr">Français</option>
                        <option value="ar">العربية</option>
                    </select>
                    <p className="text-xs text-muted-foreground">
                        {t('settings.default_language_help')}
                    </p>
                    <InputError message={form.errors.default_locale} />
                </div>
            </div>
            <Button type="submit" disabled={form.processing}>
                Save general settings
            </Button>
        </form>
    );
}

function CurrencyTab({
    initial,
}: {
    initial: NonNullable<Props['values']['currency']>;
}) {
    const form = useForm({ group: 'currency', ...initial });
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                form.patch('/admin/settings');
            }}
            className="space-y-4"
        >
            <div className="grid gap-4 sm:grid-cols-3">
                <div className="space-y-1.5">
                    <Label htmlFor="currency_code">Currency code (ISO)</Label>
                    <Input
                        id="currency_code"
                        maxLength={3}
                        value={form.data.currency_code}
                        onChange={(e) =>
                            form.setData(
                                'currency_code',
                                e.target.value.toUpperCase(),
                            )
                        }
                        placeholder="DZD"
                    />
                    <InputError message={form.errors.currency_code} />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="currency_symbol">Symbol</Label>
                    <Input
                        id="currency_symbol"
                        value={form.data.currency_symbol}
                        onChange={(e) =>
                            form.setData('currency_symbol', e.target.value)
                        }
                        placeholder="DA"
                    />
                    <InputError message={form.errors.currency_symbol} />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="currency_locale">Locale</Label>
                    <Input
                        id="currency_locale"
                        value={form.data.currency_locale}
                        onChange={(e) =>
                            form.setData('currency_locale', e.target.value)
                        }
                        placeholder="fr_DZ"
                    />
                    <InputError message={form.errors.currency_locale} />
                </div>
            </div>
            <p className="text-xs text-muted-foreground">
                Single-currency store: existing orders retain their recorded
                currency code.
            </p>
            <Button type="submit" disabled={form.processing}>
                Save currency settings
            </Button>
        </form>
    );
}

function TaxTab({ initial }: { initial: NonNullable<Props['values']['tax']> }) {
    const form = useForm({ group: 'tax', ...initial });
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                form.patch('/admin/settings');
            }}
            className="space-y-4"
        >
            <div className="flex items-center gap-2">
                <Checkbox
                    id="tax_enabled"
                    checked={form.data.tax_enabled}
                    onCheckedChange={(checked) =>
                        form.setData('tax_enabled', checked === true)
                    }
                />
                <Label htmlFor="tax_enabled">Enable tax calculation</Label>
            </div>
            <div className="max-w-xs space-y-1.5">
                <Label htmlFor="tax_rate_percent">Tax rate (%)</Label>
                <Input
                    id="tax_rate_percent"
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                    value={form.data.tax_rate_percent}
                    onChange={(e) =>
                        form.setData('tax_rate_percent', e.target.value)
                    }
                />
                <InputError message={form.errors.tax_rate_percent} />
            </div>
            <div className="space-y-2">
                <div className="flex items-center gap-2">
                    <Checkbox
                        id="tax_prices_include_tax"
                        checked={form.data.tax_prices_include_tax}
                        onCheckedChange={(checked) =>
                            form.setData(
                                'tax_prices_include_tax',
                                checked === true,
                            )
                        }
                    />
                    <Label htmlFor="tax_prices_include_tax">
                        Catalog prices include tax
                    </Label>
                </div>
                <div className="flex items-center gap-2">
                    <Checkbox
                        id="tax_apply_to_shipping"
                        checked={form.data.tax_apply_to_shipping}
                        onCheckedChange={(checked) =>
                            form.setData(
                                'tax_apply_to_shipping',
                                checked === true,
                            )
                        }
                    />
                    <Label htmlFor="tax_apply_to_shipping">
                        Apply tax to shipping
                    </Label>
                </div>
            </div>
            <Button type="submit" disabled={form.processing}>
                Save tax settings
            </Button>
        </form>
    );
}

function CheckoutTab({
    initial,
}: {
    initial: NonNullable<Props['values']['checkout']>;
}) {
    const form = useForm({ group: 'checkout', ...initial });
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                form.patch('/admin/settings');
            }}
            className="space-y-4"
        >
            <div className="max-w-xs space-y-1.5">
                <Label htmlFor="orders_unpaid_expiry_hours">
                    Unpaid order expiry (hours, 1–720)
                </Label>
                <Input
                    id="orders_unpaid_expiry_hours"
                    type="number"
                    min="1"
                    max="720"
                    value={form.data.orders_unpaid_expiry_hours}
                    onChange={(e) =>
                        form.setData(
                            'orders_unpaid_expiry_hours',
                            Number(e.target.value),
                        )
                    }
                />
                <p className="text-xs text-muted-foreground">
                    Used by the scheduled unpaid-order expiration command.
                </p>
                <InputError message={form.errors.orders_unpaid_expiry_hours} />
            </div>
            <Button type="submit" disabled={form.processing}>
                Save checkout settings
            </Button>
        </form>
    );
}

function NotificationsTab({
    initial,
}: {
    initial: NonNullable<Props['values']['notifications']>;
}) {
    const form = useForm({ group: 'notifications', ...initial });
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                form.patch('/admin/settings');
            }}
            className="space-y-4"
        >
            <div className="max-w-md space-y-1.5">
                <Label htmlFor="notifications_admin_email">
                    Admin alert email
                </Label>
                <Input
                    id="notifications_admin_email"
                    type="email"
                    value={form.data.notifications_admin_email}
                    onChange={(e) =>
                        form.setData(
                            'notifications_admin_email',
                            e.target.value,
                        )
                    }
                    placeholder="Falls back to system mail sender"
                />
                <InputError message={form.errors.notifications_admin_email} />
            </div>
            <div className="flex items-center gap-2">
                <Checkbox
                    id="notifications_low_stock_enabled"
                    checked={form.data.notifications_low_stock_enabled}
                    onCheckedChange={(checked) =>
                        form.setData(
                            'notifications_low_stock_enabled',
                            checked === true,
                        )
                    }
                />
                <Label htmlFor="notifications_low_stock_enabled">
                    Send low-stock email alerts when inventory crosses below
                    threshold
                </Label>
            </div>
            <Button type="submit" disabled={form.processing}>
                Save notification settings
            </Button>
        </form>
    );
}

function PaymentsTab({
    initial,
    canManagePaymentMethods,
}: {
    initial: NonNullable<Props['values']['payments']>;
    canManagePaymentMethods: boolean;
}) {
    const form = useForm({ group: 'payments', ...initial });
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                form.patch('/admin/settings');
            }}
            className="space-y-4"
        >
            <div className="space-y-1.5">
                <Label htmlFor="payments_manual_instructions">
                    Manual payment instructions
                </Label>
                <textarea
                    id="payments_manual_instructions"
                    rows={5}
                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                    value={form.data.payments_manual_instructions}
                    onChange={(e) =>
                        form.setData(
                            'payments_manual_instructions',
                            e.target.value,
                        )
                    }
                />
                <p className="text-xs text-muted-foreground">
                    Shown on checkout and order confirmation when manual payment
                    is selected.
                </p>
                <InputError
                    message={form.errors.payments_manual_instructions}
                />
            </div>
            <div className="flex flex-wrap items-center gap-3">
                <Button type="submit" disabled={form.processing}>
                    Save payment instructions
                </Button>
                {canManagePaymentMethods && (
                    <Button variant="outline" asChild>
                        <Link href="/admin/payment-methods">
                            Manage payment methods
                        </Link>
                    </Button>
                )}
            </div>
        </form>
    );
}

function ZRExpressTab({ configured }: { configured: boolean }) {
    const form = useForm({
        group: 'zr_express',
        zr_express_api_key: '',
        zr_express_tenant_id: '',
        zr_express_clear_credentials: false,
    });

    return (
        <div className="space-y-5">
            <div>
                <h2 className="font-medium">ZR Express API credentials</h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    Credentials are encrypted before storage and are never shown
                    again after saving. Paste the secretKey and tenantId values
                    from the JSON file provided by ZR Express.
                </p>
                <p className="mt-2 text-sm">
                    Status:{' '}
                    {configured ? 'Credentials saved' : 'Not configured'}
                </p>
            </div>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.patch('/admin/settings', {
                        onSuccess: () => form.reset(),
                    });
                }}
                className="space-y-4"
            >
                <div className="space-y-1.5">
                    <Label htmlFor="zr_express_api_key">
                        Secret key (API key)
                    </Label>
                    <Input
                        id="zr_express_api_key"
                        type="password"
                        autoComplete="new-password"
                        value={form.data.zr_express_api_key}
                        onChange={(event) =>
                            form.setData(
                                'zr_express_api_key',
                                event.target.value,
                            )
                        }
                    />
                    <InputError message={form.errors.zr_express_api_key} />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="zr_express_tenant_id">Tenant ID</Label>
                    <Input
                        id="zr_express_tenant_id"
                        value={form.data.zr_express_tenant_id}
                        onChange={(event) =>
                            form.setData(
                                'zr_express_tenant_id',
                                event.target.value,
                            )
                        }
                    />
                    <InputError message={form.errors.zr_express_tenant_id} />
                </div>
                <label className="flex items-center gap-2 text-sm">
                    <Checkbox
                        checked={form.data.zr_express_clear_credentials}
                        onCheckedChange={(checked) =>
                            form.setData(
                                'zr_express_clear_credentials',
                                checked === true,
                            )
                        }
                    />
                    Clear all saved credentials
                </label>
                <div className="flex flex-wrap gap-2">
                    <Button type="submit" disabled={form.processing}>
                        Save credentials
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={!configured}
                        onClick={() =>
                            router.post('/admin/settings/zr-express/verify')
                        }
                    >
                        Verify credentials
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={!configured}
                        onClick={() =>
                            router.post(
                                '/admin/settings/zr-express/sync-territories',
                            )
                        }
                    >
                        Sync destinations
                    </Button>
                </div>
            </form>
        </div>
    );
}

export default function AdminSettingsEdit({
    allowed_groups,
    active_group,
    values,
    can_manage_payment_methods,
    can_manage_settings,
}: Props) {
    const t = useT();
    const switchGroup = (group: string) => {
        router.get(
            '/admin/settings',
            { group },
            { preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Store settings" />
            <main className="mx-auto w-full max-w-4xl space-y-6">
                <header>
                    <h1 className="text-2xl font-semibold">Store settings</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Changes take effect immediately across checkout, emails,
                        and formatting.
                    </p>
                    {can_manage_settings && (
                        <Link
                            href="/admin/settings/oauth"
                            className="mt-3 inline-block text-sm underline"
                        >
                            Social sign-in settings
                        </Link>
                    )}
                </header>

                <div
                    role="tablist"
                    aria-label="Settings sections"
                    className="flex flex-wrap gap-1 border-b pb-2"
                >
                    {allowed_groups.map((group) => {
                        const selected = group === active_group;
                        return (
                            <button
                                key={group}
                                type="button"
                                role="tab"
                                aria-selected={selected}
                                aria-controls={`panel-${group}`}
                                onClick={() => switchGroup(group)}
                                className={`rounded-md px-3 py-1.5 text-sm font-medium transition-colors ${
                                    selected
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                }`}
                            >
                                {groupLabels[group]
                                    ? t(groupLabels[group] as TranslationKey)
                                    : group}
                            </button>
                        );
                    })}
                </div>

                <section
                    id={`panel-${active_group}`}
                    role="tabpanel"
                    className="rounded-lg border p-6"
                >
                    {active_group === 'general' && values.general && (
                        <GeneralTab initial={values.general} />
                    )}
                    {active_group === 'currency' && values.currency && (
                        <CurrencyTab initial={values.currency} />
                    )}
                    {active_group === 'tax' && values.tax && (
                        <TaxTab initial={values.tax} />
                    )}
                    {active_group === 'checkout' && values.checkout && (
                        <CheckoutTab initial={values.checkout} />
                    )}
                    {active_group === 'notifications' &&
                        values.notifications && (
                            <NotificationsTab initial={values.notifications} />
                        )}
                    {active_group === 'payments' && values.payments && (
                        <PaymentsTab
                            initial={values.payments}
                            canManagePaymentMethods={can_manage_payment_methods}
                        />
                    )}
                    {active_group === 'zr_express' && values.zr_express && (
                        <ZRExpressTab
                            configured={values.zr_express.configured}
                        />
                    )}
                    {active_group === 'shipping' && values.shipping && (
                        <ShippingTab initial={values.shipping} />
                    )}
                </section>
            </main>
        </>
    );
}

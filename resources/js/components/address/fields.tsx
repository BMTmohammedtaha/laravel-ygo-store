import { useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';
import type { TranslationKey } from '@/i18n/catalogs';

export type AddressForm = {
    first_name: string;
    last_name: string;
    company: string;
    phone: string;
    line_1: string;
    line_2: string;
    city: string;
    state: string;
    postal_code: string;
    country: string;
    label: string;
    baladiya_id: string;
    wilaya_code: string;
    save_address: boolean;
    is_default_shipping?: boolean;
    is_default_billing?: boolean;
};

type WilayaOption = {
    id: number;
    code: string;
    name_fr: string;
    name_ar: string | null;
};

type BaladiyaOption = {
    id: number;
    name_fr: string;
    name_ar: string | null;
};

export const emptyAddressForm = (): AddressForm => ({
    first_name: '',
    last_name: '',
    company: '',
    phone: '',
    line_1: '',
    line_2: '',
    city: '',
    state: '',
    postal_code: '',
    country: 'DZ',
    label: '',
    baladiya_id: '',
    wilaya_code: '',
    save_address: false,
    is_default_shipping: false,
    is_default_billing: false,
});

type AddressFieldsProps = {
    value: AddressForm;
    onChange: (value: AddressForm) => void;
    errors: Record<string, string | undefined>;
    prefix?: string;
    showSave?: boolean;
    showDefaults?: boolean;
};

export function AddressFields({
    value,
    onChange,
    errors,
    prefix = '',
    showSave = false,
    showDefaults = false,
}: AddressFieldsProps) {
    const t = useT();
    const locale = (usePage().props as { locale?: string }).locale ?? 'en';
    const [wilayas, setWilayas] = useState<WilayaOption[]>([]);
    const [baladiyas, setBaladiyas] = useState<BaladiyaOption[]>([]);
    const [loadingBaladiyas, setLoadingBaladiyas] = useState(false);

    useEffect(() => {
        fetch('/locations/wilayas', {
            headers: { Accept: 'application/json' },
        })
            .then((response) => response.json())
            .then((result) => setWilayas(result.data ?? []))
            .catch(() => setWilayas([]));
    }, []);

    useEffect(() => {
        const wilaya = wilayas.find((item) => item.code === value.wilaya_code);
        if (!wilaya) {
            setBaladiyas([]);
            return;
        }

        const controller = new AbortController();
        setLoadingBaladiyas(true);
        fetch(`/locations/wilayas/${wilaya.id}/baladiyas`, {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
        })
            .then((response) => response.json())
            .then((result) => setBaladiyas(result.data ?? []))
            .catch(() => undefined)
            .finally(() => setLoadingBaladiyas(false));

        return () => controller.abort();
    }, [value.wilaya_code, wilayas]);

    const set = (key: keyof AddressForm, next: string | boolean) =>
        onChange({ ...value, [key]: next });
    const errorKey = (key: keyof AddressForm) =>
        prefix ? `${prefix}.${key}` : key;
    const fieldId = (key: keyof AddressForm) =>
        prefix ? `${prefix}[${key}]` : key;

    const textFields: [keyof AddressForm, TranslationKey, boolean][] = [
        ['first_name', 'checkout.first_name', true],
        ['last_name', 'checkout.last_name', true],
        ['company', 'checkout.company', false],
        ['phone', 'checkout.phone', false],
        ['line_1', 'checkout.address_line_1', true],
        ['line_2', 'checkout.address_line_2', false],
        ['postal_code', 'checkout.postal_code', true],
        ['country', 'checkout.country_code_format', true],
    ];

    return (
        <div className="grid gap-3 sm:grid-cols-2">
            {textFields.map(([key, label, required]) => (
                <div
                    key={key}
                    className={key === 'line_1' ? 'sm:col-span-2' : ''}
                >
                    <Label htmlFor={fieldId(key)}>
                        {t(label)}
                        {required && (
                            <span className="ml-0.5 text-destructive">*</span>
                        )}
                    </Label>
                    <Input
                        id={fieldId(key)}
                        value={String(value[key])}
                        maxLength={key === 'country' ? 2 : undefined}
                        aria-invalid={Boolean(errors[errorKey(key)])}
                        onChange={(event) =>
                            set(
                                key,
                                key === 'country'
                                    ? event.target.value.toUpperCase()
                                    : event.target.value,
                            )
                        }
                    />
                    {errors[errorKey(key)] && (
                        <p className="mt-1 text-xs text-destructive">
                            {errors[errorKey(key)]}
                        </p>
                    )}
                </div>
            ))}

            {value.country === 'DZ' ? (
                <>
                    <div>
                        <Label htmlFor={fieldId('wilaya_code')}>
                            {t('checkout.wilaya')} *
                        </Label>
                        <select
                            id={fieldId('wilaya_code')}
                            value={value.wilaya_code}
                            onChange={(event) =>
                                onChange({
                                    ...value,
                                    wilaya_code: event.target.value,
                                    baladiya_id: '',
                                })
                            }
                            className="mt-1 h-9 w-full rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">
                                {t('checkout.select_wilaya')}
                            </option>
                            {wilayas.map((wilaya) => (
                                <option key={wilaya.code} value={wilaya.code}>
                                    {wilaya.code} —{' '}
                                    {locale === 'ar'
                                        ? wilaya.name_ar || wilaya.name_fr
                                        : wilaya.name_fr}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label htmlFor={fieldId('baladiya_id')}>
                            {t('checkout.baladiya')} *
                        </Label>
                        <select
                            id={fieldId('baladiya_id')}
                            value={value.baladiya_id}
                            onChange={(event) =>
                                set('baladiya_id', event.target.value)
                            }
                            disabled={!value.wilaya_code || loadingBaladiyas}
                            className="mt-1 h-9 w-full rounded-md border bg-background px-3 text-sm disabled:opacity-60"
                            aria-invalid={Boolean(
                                errors[errorKey('baladiya_id')],
                            )}
                        >
                            <option value="">
                                {loadingBaladiyas
                                    ? t('checkout.loading')
                                    : t('checkout.select_baladiya')}
                            </option>
                            {baladiyas.map((baladiya) => (
                                <option key={baladiya.id} value={baladiya.id}>
                                    {locale === 'ar'
                                        ? baladiya.name_ar || baladiya.name_fr
                                        : baladiya.name_fr}
                                </option>
                            ))}
                        </select>
                        {errors[errorKey('baladiya_id')] && (
                            <p className="mt-1 text-xs text-destructive">
                                {errors[errorKey('baladiya_id')]}
                            </p>
                        )}
                    </div>
                </>
            ) : (
                <>
                    <div>
                        <Label htmlFor={fieldId('city')}>
                            {t('checkout.city')} *
                        </Label>
                        <Input
                            id={fieldId('city')}
                            value={value.city}
                            onChange={(event) =>
                                set('city', event.target.value)
                            }
                            aria-invalid={Boolean(errors[errorKey('city')])}
                        />
                        {errors[errorKey('city')] && (
                            <p className="mt-1 text-xs text-destructive">
                                {errors[errorKey('city')]}
                            </p>
                        )}
                    </div>
                    <div>
                        <Label htmlFor={fieldId('state')}>
                            {t('checkout.state_prefecture')}
                        </Label>
                        <Input
                            id={fieldId('state')}
                            value={value.state}
                            onChange={(event) =>
                                set('state', event.target.value)
                            }
                        />
                    </div>
                </>
            )}

            {showSave && (
                <div className="sm:col-span-2">
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={value.save_address}
                            onChange={(event) =>
                                set('save_address', event.target.checked)
                            }
                        />
                        {t('checkout.save_address_book')}
                    </label>
                    {errors[`${prefix}.save_address`] && (
                        <p className="mt-1 text-xs text-destructive">
                            {errors[`${prefix}.save_address`]}
                        </p>
                    )}
                </div>
            )}
            {showDefaults && (
                <div className="grid gap-2 sm:col-span-2">
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox
                            checked={value.is_default_shipping}
                            onCheckedChange={(checked) =>
                                set('is_default_shipping', checked === true)
                            }
                        />
                        {t('checkout.default_shipping')}
                    </label>
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox
                            checked={value.is_default_billing}
                            onCheckedChange={(checked) =>
                                set('is_default_billing', checked === true)
                            }
                        />
                        {t('checkout.default_billing')}
                    </label>
                </div>
            )}
        </div>
    );
}

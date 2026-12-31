import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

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
    save_address: boolean;
    is_default_shipping?: boolean;
    is_default_billing?: boolean;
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
    country: 'US',
    label: '',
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
    const set = (key: keyof AddressForm, next: string | boolean) =>
        onChange({ ...value, [key]: next });

    const errorKey = (key: keyof AddressForm) =>
        prefix ? `${prefix}.${key}` : key;

    const fieldPrefix = (key: keyof AddressForm) =>
        prefix ? `${prefix}[${key}]` : key;

    return (
        <div className="grid gap-3 sm:grid-cols-2">
            {(
                [
                    ['first_name', 'First name', true],
                    ['last_name', 'Last name', true],
                    ['company', 'Company', false],
                    ['phone', 'Phone', false],
                    ['line_1', 'Address line 1', true],
                    ['line_2', 'Address line 2', false],
                    ['city', 'City', true],
                    ['state', 'State / prefecture', false],
                    ['postal_code', 'Postal code', true],
                    ['country', 'Country code (2 letters)', true],
                ] as const
            ).map(([key, label, required]) => (
                <div
                    key={key}
                    className={key === 'line_1' ? 'sm:col-span-2' : ''}
                >
                    <Label htmlFor={fieldPrefix(key)}>
                        {label}
                        {required && (
                            <span className="ml-0.5 text-destructive">*</span>
                        )}
                    </Label>
                    <Input
                        id={fieldPrefix(key)}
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
                        Save this address to my address book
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
                        Default shipping address
                    </label>
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox
                            checked={value.is_default_billing}
                            onCheckedChange={(checked) =>
                                set('is_default_billing', checked === true)
                            }
                        />
                        Default billing address
                    </label>
                </div>
            )}
        </div>
    );
}

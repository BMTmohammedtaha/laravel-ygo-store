import { Badge } from '@/components/ui/badge';

export interface AddressCardData {
    id?: number;
    label?: string | null;
    first_name: string;
    last_name: string;
    company?: string | null;
    phone?: string | null;
    line_1: string;
    line_2?: string | null;
    city: string;
    state?: string | null;
    postal_code: string;
    country: string;
    is_default_shipping?: boolean;
    is_default_billing?: boolean;
}

export function AddressCard({
    address,
    selected,
    onSelect,
}: {
    address: AddressCardData;
    selected?: boolean;
    onSelect?: () => void;
}) {
    return (
        <label className="flex cursor-pointer gap-3 rounded-lg border border-border p-3 text-sm transition">
            {onSelect && (
                <input
                    type="radio"
                    name="saved-address"
                    checked={selected ?? false}
                    onChange={onSelect}
                    className="mt-1"
                />
            )}
            <span>
                <span className="flex flex-wrap items-center gap-2 font-medium">
                    {address.first_name} {address.last_name}
                    {address.label && (
                        <Badge variant="outline">{address.label}</Badge>
                    )}
                    {address.is_default_shipping && (
                        <Badge variant="outline" className="text-primary">
                            Default Shipping
                        </Badge>
                    )}
                    {address.is_default_billing && (
                        <Badge variant="outline" className="text-primary">
                            Default Billing
                        </Badge>
                    )}
                </span>
                <span className="mt-1 block text-muted-foreground">
                    {address.line_1}
                    {address.line_2 ? `, ${address.line_2}` : ''},{' '}
                    {address.city}
                    {address.state ? `, ${address.state}` : ''}{' '}
                    {address.postal_code}, {address.country}
                </span>
                {address.phone && (
                    <span className="mt-1 block text-xs text-muted-foreground">
                        {address.phone}
                    </span>
                )}
            </span>
        </label>
    );
}

export default AddressCard;

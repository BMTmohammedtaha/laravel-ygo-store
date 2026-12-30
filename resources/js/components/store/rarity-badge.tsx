import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

export type RarityValue =
    | { name: string; abbreviation?: string | null }
    | string;

export type RarityBadgeProps = {
    rarity: RarityValue;
    className?: string;
};

export function RarityBadge({ rarity, className }: RarityBadgeProps) {
    const name = typeof rarity === 'string' ? rarity : rarity.name;
    const abbreviation =
        typeof rarity === 'string' ? undefined : rarity.abbreviation;

    return (
        <Badge
            variant="outline"
            title={abbreviation ? `${name} (${abbreviation})` : name}
            className={cn('border-gold/40 bg-gold/15 text-gold-ink', className)}
        >
            {name}
        </Badge>
    );
}

export default RarityBadge;

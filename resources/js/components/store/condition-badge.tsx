import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

export type ConditionValue =
    | { name: string; abbreviation?: string | null }
    | string;

export type ConditionBadgeProps = {
    condition: ConditionValue;
    className?: string;
};

const toneByAbbreviation: Record<string, string> = {
    NM: 'border-success/30 bg-success/10 text-success',
    LP: 'border-success/30 bg-success/10 text-success',
    MP: 'border-warning/30 bg-warning/10 text-warning',
    HP: 'border-warning/40 bg-warning/15 text-warning',
    DMG: 'border-danger/30 bg-danger/10 text-danger',
};

function resolveCondition(condition: ConditionValue) {
    if (typeof condition === 'string') {
        return { name: condition, label: condition, abbreviation: condition };
    }

    return {
        name: condition.name,
        label: condition.abbreviation?.trim() || condition.name,
        abbreviation: condition.abbreviation?.trim() || condition.name,
    };
}

export function ConditionBadge({ condition, className }: ConditionBadgeProps) {
    const { name, label, abbreviation } = resolveCondition(condition);
    const tone = toneByAbbreviation[abbreviation.toUpperCase()] ?? '';

    return (
        <Badge
            variant="outline"
            title={name}
            className={cn(
                tone || 'border-border bg-muted text-foreground',
                className,
            )}
        >
            {label}
        </Badge>
    );
}

export default ConditionBadge;

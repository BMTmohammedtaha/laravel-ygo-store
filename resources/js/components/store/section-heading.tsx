import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type SectionHeadingProps = {
    title: ReactNode;
    subtitle?: ReactNode;
    action?: ReactNode;
    as?: 'h1' | 'h2' | 'h3' | 'h4';
    className?: string;
};

export function SectionHeading({
    title,
    subtitle,
    action,
    as: Heading = 'h2',
    className,
}: SectionHeadingProps) {
    return (
        <div
            className={cn(
                'flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between',
                className,
            )}
        >
            <div className="space-y-1">
                <Heading className="text-xl font-semibold tracking-tight md:text-2xl">
                    {title}
                </Heading>
                {subtitle && (
                    <p className="text-sm text-muted-foreground">{subtitle}</p>
                )}
            </div>
            {action && <div className="shrink-0">{action}</div>}
        </div>
    );
}

export default SectionHeading;

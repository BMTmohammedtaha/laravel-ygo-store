import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

type Props = {
    id: string;
    icon: LucideIcon;
    title: string;
    description: string;
    status?: ReactNode;
    children: ReactNode;
};

export default function SecuritySection({
    id,
    icon: Icon,
    title,
    description,
    status,
    children,
}: Props) {
    return (
        <section
            aria-labelledby={`${id}-heading`}
            className="rounded-xl border border-border bg-card text-card-foreground"
        >
            <header className="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
                <div className="flex items-start gap-3">
                    <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                        <Icon className="size-5" aria-hidden="true" />
                    </div>
                    <div>
                        <h2
                            id={`${id}-heading`}
                            className="text-base font-semibold tracking-tight"
                        >
                            {title}
                        </h2>
                        <p className="mt-0.5 text-sm text-muted-foreground">
                            {description}
                        </p>
                    </div>
                </div>
                {status}
            </header>
            <div className="px-5 py-5 sm:px-6">{children}</div>
        </section>
    );
}

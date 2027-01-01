import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { PaginationLink } from '@/types';
import { useT } from '@/lib/i18n';

export type PaginationPaginator = {
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

export type PaginationProps = {
    paginator: PaginationPaginator;
    className?: string;
};

function cleanLabel(label: string): string {
    return label.replace(/&laquo;|&raquo;/g, '').trim();
}

function isEllipsis(label: string): boolean {
    return label.includes('...') || label.includes('&hellip;');
}

export function Pagination({ paginator, className }: PaginationProps) {
    const t = useT();
    if (paginator.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={t('common.pagination')}
            className={cn('flex flex-col items-center gap-2 py-4', className)}
        >
            <p className="text-xs text-muted-foreground">
                {paginator.total > 0 &&
                paginator.from !== null &&
                paginator.to !== null
                    ? t('common.showing_range', {
                          from: paginator.from,
                          to: paginator.to,
                          total: paginator.total,
                      })
                    : t('common.page_of', {
                          page: paginator.current_page,
                          total: paginator.last_page,
                      })}
            </p>
            <ul className="flex flex-wrap items-center justify-center gap-1">
                {paginator.links.map((link, index) => {
                    const isFirst = index === 0;
                    const isLast = index === paginator.links.length - 1;
                    const label = isFirst
                        ? t('common.previous')
                        : isLast
                          ? t('common.next')
                          : cleanLabel(link.label);
                    const ellipsis = isEllipsis(link.label);

                    if (ellipsis) {
                        return (
                            <li key={`ellipsis-${index}`}>
                                <span
                                    className="flex h-9 w-9 items-center justify-center text-muted-foreground"
                                    aria-hidden="true"
                                >
                                    …
                                </span>
                            </li>
                        );
                    }

                    if (link.url === null) {
                        return (
                            <li key={`disabled-${index}`}>
                                <span
                                    className="flex h-9 w-9 items-center justify-center rounded-md border border-border text-muted-foreground opacity-50"
                                    aria-disabled="true"
                                    aria-label={label}
                                >
                                    {isFirst ? (
                                        <ChevronLeft className="size-4" />
                                    ) : isLast ? (
                                        <ChevronRight className="size-4" />
                                    ) : (
                                        label
                                    )}
                                </span>
                            </li>
                        );
                    }

                    const isActive = link.active;

                    return (
                        <li key={`link-${index}`}>
                            {isActive ? (
                                <span
                                    className="flex h-9 w-9 items-center justify-center rounded-md bg-primary text-sm font-medium text-primary-foreground"
                                    aria-current="page"
                                >
                                    {label}
                                </span>
                            ) : (
                                <Link
                                    href={link.url}
                                    preserveState
                                    className={cn(
                                        'flex h-9 w-9 items-center justify-center rounded-md border border-border bg-background text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                                        isFirst && '!w-auto px-3',
                                        isLast && '!w-auto px-3',
                                    )}
                                >
                                    {isFirst && (
                                        <>
                                            <ChevronLeft className="me-1 size-4" />
                                            {label}
                                        </>
                                    )}
                                    {isLast && (
                                        <>
                                            {label}
                                            <ChevronRight className="ms-1 size-4" />
                                        </>
                                    )}
                                    {!isFirst && !isLast && label}
                                </Link>
                            )}
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}

export default Pagination;

import { Link } from '@inertiajs/react';
import { Heart } from 'lucide-react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import type { NavItem } from '@/types';

export type AccountLayoutProps = {
    title?: string;
    description?: string;
    navItems?: NavItem[];
    children: React.ReactNode;
};

const defaultNavItems: NavItem[] = [
    {
        title: 'Wishlist',
        href: '/account/wishlist',
        icon: Heart,
    },
];

export default function AccountLayout({
    title,
    description,
    navItems = defaultNavItems,
    children,
}: AccountLayoutProps) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const hasNav = navItems.length > 0;

    return (
        <div className="flex flex-col gap-6 lg:flex-row lg:gap-10">
            {hasNav && (
                <aside className="w-full shrink-0 lg:w-56">
                    <nav
                        aria-label="Account"
                        className="flex flex-row gap-1 overflow-x-auto pb-1 lg:flex-col lg:gap-1 lg:overflow-visible lg:pb-0"
                    >
                        {navItems.map((item) => (
                            <Link
                                key={item.title}
                                href={item.href}
                                className={cn(
                                    'flex shrink-0 items-center gap-2 rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground',
                                    isCurrentOrParentUrl(item.href)
                                        ? 'bg-accent text-accent-foreground'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {item.icon && <item.icon className="size-4" />}
                                {item.title}
                            </Link>
                        ))}
                    </nav>
                </aside>
            )}

            <section className="min-w-0 flex-1">
                {(title || description) && (
                    <header className="mb-6 space-y-1">
                        {title && (
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {title}
                            </h1>
                        )}
                        {description && (
                            <p className="text-sm text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </header>
                )}
                {children}
            </section>
        </div>
    );
}

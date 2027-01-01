import { Link, usePage } from '@inertiajs/react';
import {
    CreditCard,
    Heart,
    Home,
    Package,
    ShieldCheck,
    Truck,
    User,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import { useT } from '@/lib/i18n';

export type AccountNavItem = {
    title: string;
    href: string;
    icon: React.ElementType;
};

export default function AccountNav({ items }: { items?: AccountNavItem[] }) {
    const currentPath = usePage().url.split('?')[0];
    const t = useT();
    const navItems = items ?? [
        { title: t('nav.dashboard'), href: '/account', icon: Home },
        { title: t('nav.orders'), href: '/account/orders', icon: Package },
        { title: t('nav.addresses'), href: '/account/addresses', icon: Truck },
        { title: t('nav.wishlist'), href: '/account/wishlist', icon: Heart },
        { title: t('nav.profile'), href: '/account/profile', icon: User },
    ];

    const isActive = (href: string) =>
        href === '/account'
            ? currentPath === '/account'
            : currentPath === href || currentPath.startsWith(href + '/');

    const linkClass = (href: string) =>
        cn(
            'flex shrink-0 flex-row items-center gap-2 rounded-md px-3 py-2 text-start text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground',
            isActive(href)
                ? 'bg-accent text-accent-foreground'
                : 'text-muted-foreground',
        );

    return (
        <aside className="w-full shrink-0 lg:w-56">
            <nav
                aria-label={t('nav.account')}
                className="flex flex-row gap-1 overflow-x-auto pb-1 lg:sticky lg:top-24 lg:flex-col lg:overflow-visible lg:pb-0"
            >
                {navItems.map((item) => (
                    <Link
                        key={item.title}
                        href={item.href}
                        className={linkClass(item.href)}
                        aria-current={isActive(item.href) ? 'page' : undefined}
                    >
                        <item.icon className="size-4" aria-hidden="true" />
                        {item.title}
                    </Link>
                ))}
                <Link
                    href="/settings/security"
                    className={linkClass('/settings/security')}
                    aria-current={
                        isActive('/settings/security') ? 'page' : undefined
                    }
                >
                    <ShieldCheck className="size-4" aria-hidden="true" />
                    {t('nav.security')}
                </Link>
                <Link href="/" className={cn(linkClass('/'), 'lg:mt-2')}>
                    <CreditCard className="size-4" aria-hidden="true" />
                    {t('nav.continue_shopping')}
                </Link>
            </nav>
        </aside>
    );
}

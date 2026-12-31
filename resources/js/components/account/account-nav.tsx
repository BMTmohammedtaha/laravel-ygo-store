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

export type AccountNavItem = {
    title: string;
    href: string;
    icon: React.ElementType;
};

const defaultNavItems: AccountNavItem[] = [
    { title: 'Dashboard', href: '/account', icon: Home },
    { title: 'Orders', href: '/account/orders', icon: Package },
    { title: 'Addresses', href: '/account/addresses', icon: Truck },
    { title: 'Wishlist', href: '/account/wishlist', icon: Heart },
    { title: 'Profile', href: '/account/profile', icon: User },
];

export default function AccountNav({ items }: { items?: AccountNavItem[] }) {
    const currentPath = usePage().url.split('?')[0];
    const navItems = items ?? defaultNavItems;

    const isActive = (href: string) =>
        href === '/account'
            ? currentPath === '/account'
            : currentPath === href || currentPath.startsWith(href + '/');

    const linkClass = (href: string) =>
        cn(
            'flex shrink-0 items-center gap-2 rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground',
            isActive(href)
                ? 'bg-accent text-accent-foreground'
                : 'text-muted-foreground',
        );

    return (
        <aside className="w-full shrink-0 lg:w-56">
            <nav
                aria-label="Account"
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
                    Security
                </Link>
                <Link
                    href="/"
                    className={cn(linkClass('/'), 'lg:mt-2')}
                >
                    <CreditCard className="size-4" aria-hidden="true" />
                    Continue shopping
                </Link>
            </nav>
        </aside>
    );
}
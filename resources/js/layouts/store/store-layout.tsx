import { Link, usePage } from '@inertiajs/react';
import { Menu, ShieldCheck, ShoppingBag, Sparkles } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import CartHeaderLink from '@/components/store/cart-header-link';
import { StoreBreadcrumbs } from '@/components/store/breadcrumbs';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { UserMenuContent } from '@/components/user-menu-content';
import { useCart } from '@/hooks/use-cart';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useInitials } from '@/hooks/use-initials';
import { cn, toUrl } from '@/lib/utils';
import { home, login, register } from '@/routes';
import { index as cardsIndex } from '@/routes/cards';
import { index as productsIndex } from '@/routes/products';
import type { BreadcrumbItem, NavItem } from '@/types';

export type StoreLayoutBreadcrumb = {
    title: string;
    href?: BreadcrumbItem['href'];
};

export type StoreLayoutProps = {
    breadcrumbs?: StoreLayoutBreadcrumb[];
    children: React.ReactNode;
    headerSearch?: React.ReactNode;
    headerActions?: React.ReactNode;
    cartSlot?: React.ReactNode;
    navItems?: NavItem[];
};

const defaultNavItems: NavItem[] = [
    { title: 'Shop', href: productsIndex() },
    { title: 'Cards', href: cardsIndex() },
];

const footerGroups: { title: string; links: NavItem[] }[] = [
    {
        title: 'Catalog',
        links: [
            { title: 'All products', href: productsIndex() },
            { title: 'Cards', href: cardsIndex() },
        ],
    },
];

export default function StoreLayout({
    breadcrumbs = [],
    children,
    headerSearch,
    headerActions,
    cartSlot,
    navItems = defaultNavItems,
}: StoreLayoutProps) {
    const { auth, store } = usePage().props;
    const { count: cartCount } = useCart();
    const getInitials = useInitials();
    const { isCurrentUrl } = useCurrentUrl();

    const storeName = store?.name || 'Store';
    const activeFooterGroups = footerGroups.filter(
        (group) => group.links.length > 0,
    );

    return (
        <div className="flex min-h-svh flex-col bg-background text-foreground">
            <header className="sticky top-0 z-40 border-b border-border/80 bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/80">
                <div className="mx-auto flex h-16 w-full max-w-7xl items-center gap-3 px-4 md:px-6 lg:px-8">
                    <div className="lg:hidden">
                        <Sheet>
                            <SheetTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Open navigation menu"
                                >
                                    <Menu className="size-5" />
                                </Button>
                            </SheetTrigger>
                            <SheetContent
                                side="left"
                                className="flex flex-col gap-6"
                            >
                                <SheetTitle className="sr-only">
                                    Store navigation
                                </SheetTitle>
                                <SheetHeader>
                                    <Link
                                        href={home()}
                                        className="flex items-center gap-2 font-semibold"
                                    >
                                        <AppLogoIcon className="size-6 fill-current text-primary" />
                                        <span>{storeName}</span>
                                    </Link>
                                </SheetHeader>
                                <nav
                                    aria-label="Mobile navigation"
                                    className="flex flex-col gap-1 px-2"
                                >
                                    {navItems.map((item) => (
                                        <SheetClose asChild key={item.title}>
                                            <Link
                                                href={item.href}
                                                className={cn(
                                                    'flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground',
                                                    isCurrentUrl(item.href) &&
                                                        'bg-accent text-accent-foreground',
                                                )}
                                            >
                                                {item.icon && (
                                                    <item.icon className="size-4" />
                                                )}
                                                {item.title}
                                            </Link>
                                        </SheetClose>
                                    ))}
                                    <SheetClose asChild>
                                        <Link
                                            href="/cart"
                                            className="flex items-center justify-between gap-2 rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                                        >
                                            <span className="flex items-center gap-2">
                                                <ShoppingBag className="size-4" />
                                                Cart
                                            </span>
                                            {cartCount > 0 && (
                                                <span className="rounded-full bg-primary px-2 py-0.5 text-xs text-primary-foreground">
                                                    {cartCount > 99
                                                        ? '99+'
                                                        : cartCount}
                                                </span>
                                            )}
                                        </Link>
                                    </SheetClose>
                                </nav>
                                <div className="mt-auto flex flex-col gap-2 border-t border-border px-2 pt-4">
                                    {auth.user ? (
                                        <SheetClose asChild>
                                            <Link
                                                href={toUrl(home())}
                                                className="rounded-md px-3 py-2 text-sm font-medium hover:bg-accent"
                                            >
                                                Home
                                            </Link>
                                        </SheetClose>
                                    ) : (
                                        <>
                                            <SheetClose asChild>
                                                <Link
                                                    href={login()}
                                                    className="rounded-md px-3 py-2 text-sm font-medium hover:bg-accent"
                                                >
                                                    Log in
                                                </Link>
                                            </SheetClose>
                                            <SheetClose asChild>
                                                <Link
                                                    href={register()}
                                                    className="rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                                                >
                                                    Register
                                                </Link>
                                            </SheetClose>
                                        </>
                                    )}
                                </div>
                            </SheetContent>
                        </Sheet>
                    </div>

                    <Link
                        href={home()}
                        className="flex shrink-0 items-center gap-2 font-semibold"
                    >
                        <AppLogoIcon className="size-7 fill-current text-primary" />
                        <span className="hidden text-base tracking-tight sm:inline">
                            {storeName}
                        </span>
                    </Link>

                    <nav
                        aria-label="Primary navigation"
                        className="ml-4 hidden items-center gap-1 lg:flex"
                    >
                        {navItems.map((item) => (
                            <Link
                                key={item.title}
                                href={item.href}
                                className={cn(
                                    'rounded-md px-3 py-2 text-sm font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground',
                                    isCurrentUrl(item.href) &&
                                        'text-foreground',
                                )}
                            >
                                {item.icon && (
                                    <item.icon className="mr-1 size-4" />
                                )}
                                {item.title}
                            </Link>
                        ))}
                    </nav>

                    {headerSearch && (
                        <div className="ml-auto hidden w-full max-w-sm md:block">
                            {headerSearch}
                        </div>
                    )}

                    <div className="ml-auto flex items-center gap-2 md:ml-2">
                        {headerActions}
                        {cartSlot ?? <CartHeaderLink />}
                        {auth.user ? (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="rounded-full"
                                        aria-label="Account menu"
                                    >
                                        <Avatar className="size-8">
                                            <AvatarFallback>
                                                {getInitials(auth.user.name)}
                                            </AvatarFallback>
                                        </Avatar>
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    className="w-56"
                                >
                                    <UserMenuContent user={auth.user} />
                                </DropdownMenuContent>
                            </DropdownMenu>
                        ) : (
                            <div className="flex items-center gap-2">
                                <Button variant="ghost" size="sm" asChild>
                                    <Link href={login()}>Log in</Link>
                                </Button>
                                <Button size="sm" asChild>
                                    <Link href={register()}>Register</Link>
                                </Button>
                            </div>
                        )}
                    </div>
                </div>
            </header>

            <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-6 md:px-6 lg:px-8">
                {breadcrumbs.length > 0 && (
                    <StoreBreadcrumbs
                        items={breadcrumbs.map((item) => ({
                            title: item.title,
                            href: item.href ? toUrl(item.href) : undefined,
                        }))}
                        className="mb-4"
                    />
                )}
                {children}
            </main>

            <footer className="border-t border-border bg-muted/30">
                <div className="mx-auto w-full max-w-7xl px-4 py-10 md:px-6 lg:px-8">
                    <div className="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="space-y-3">
                            <Link
                                href={home()}
                                className="flex items-center gap-2 font-semibold"
                            >
                                <AppLogoIcon className="size-6 fill-current text-primary" />
                                {storeName}
                            </Link>
                            {store?.email && (
                                <a
                                    href={`mailto:${store.email}`}
                                    className="block text-sm text-muted-foreground hover:text-foreground"
                                >
                                    {store.email}
                                </a>
                            )}
                        </div>

                        {activeFooterGroups.map((group) => (
                            <div key={group.title} className="space-y-3">
                                <h2 className="text-sm font-semibold tracking-tight">
                                    {group.title}
                                </h2>
                                <ul className="space-y-2 text-sm">
                                    {group.links.map((link) => (
                                        <li key={link.title}>
                                            <Link
                                                href={link.href}
                                                className="text-muted-foreground transition-colors hover:text-foreground"
                                            >
                                                {link.title}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>

                    <div className="mt-8 flex flex-col gap-2 border-t border-border pt-6 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            © {new Date().getFullYear()} {storeName}. All rights
                            reserved.
                        </p>
                        <div className="flex items-center gap-4">
                            <span className="inline-flex items-center gap-1">
                                <ShieldCheck className="size-3.5" />
                                Secure checkout
                            </span>
                            <span className="inline-flex items-center gap-1">
                                <ShoppingBag className="size-3.5" />
                                Trusted store
                            </span>
                            <span className="inline-flex items-center gap-1">
                                <Sparkles className="size-3.5" />
                                Collector focused
                            </span>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    );
}

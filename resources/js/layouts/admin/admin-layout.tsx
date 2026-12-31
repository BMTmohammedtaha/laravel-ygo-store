import { Link, usePage } from '@inertiajs/react';
import {
    Boxes,
    Languages,
    LayoutDashboard,
    LibraryBig,
    ShoppingBag,
    Tags,
} from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { StoreBreadcrumbs } from '@/components/store/breadcrumbs';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Separator } from '@/components/ui/separator';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarInset,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarProvider,
    SidebarTrigger,
} from '@/components/ui/sidebar';
import { UserMenuContent } from '@/components/user-menu-content';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useInitials } from '@/hooks/use-initials';
import { toUrl } from '@/lib/utils';
import { login } from '@/routes';
import { dashboard } from '@/routes/admin';
import { index as ordersIndex } from '@/routes/admin/orders';
import type { BreadcrumbItem, NavItem } from '@/types';

export const adminNav: { label: string; items: NavItem[] }[] = [
    {
        label: 'Overview',
        items: [
            { title: 'Dashboard', href: dashboard(), icon: LayoutDashboard },
            { title: 'Products', href: '/admin/products', icon: Boxes },
        ],
    },
    {
        label: 'Orders',
        items: [{ title: 'Orders', href: ordersIndex(), icon: ShoppingBag }],
    },
    {
        label: 'Catalog data',
        items: [
            { title: 'Cards', href: '/admin/cards', icon: LibraryBig },
            { title: 'Card sets', href: '/admin/card-sets', icon: LibraryBig },
            { title: 'Categories', href: '/admin/categories', icon: Tags },
            {
                title: 'Reference data',
                href: '/admin/archetypes',
                icon: Languages,
            },
        ],
    },
];

export type AdminLayoutProps = {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
    navGroups?: { label: string; items: NavItem[] }[];
};

export default function AdminLayout({
    breadcrumbs = [],
    children,
    navGroups = adminNav,
}: AdminLayoutProps) {
    const { auth, store, sidebarOpen } = usePage().props;
    const permissions = auth.permissions ?? {};
    const visibleNavGroups = navGroups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => {
                if (item.title === 'Dashboard')
                    return permissions['dashboard.view'] === true;
                if (item.title === 'Orders')
                    return permissions['orders.view'] === true;
                if (item.title === 'Products')
                    return permissions['products.view'] === true;
                if (
                    [
                        'Cards',
                        'Card sets',
                        'Categories',
                        'Reference data',
                    ].includes(item.title)
                )
                    return permissions['cards.manage'] === true;
                return false;
            }),
        }))
        .filter((group) => group.items.length > 0);
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const getInitials = useInitials();

    return (
        <SidebarProvider defaultOpen={sidebarOpen}>
            <Sidebar collapsible="icon" variant="inset">
                <SidebarHeader>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton size="lg" asChild>
                                <Link href={dashboard()} prefetch>
                                    <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-primary text-primary-foreground">
                                        <AppLogoIcon className="size-5 fill-current" />
                                    </div>
                                    <div className="ml-1 grid flex-1 text-left text-sm">
                                        <span className="truncate leading-tight font-semibold">
                                            {store?.name || 'Admin'}
                                        </span>
                                        <span className="truncate text-xs text-muted-foreground">
                                            Admin
                                        </span>
                                    </div>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarHeader>

                <SidebarContent>
                    {visibleNavGroups.map((group) => (
                        <SidebarGroup key={group.label}>
                            <SidebarGroupLabel>{group.label}</SidebarGroupLabel>
                            <SidebarMenu>
                                {group.items.map((item) => (
                                    <SidebarMenuItem key={item.title}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={isCurrentOrParentUrl(
                                                item.href,
                                            )}
                                            tooltip={{ children: item.title }}
                                        >
                                            <Link href={item.href} prefetch>
                                                {item.icon && <item.icon />}
                                                <span>{item.title}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                ))}
                            </SidebarMenu>
                        </SidebarGroup>
                    ))}
                </SidebarContent>

                <SidebarFooter>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <div className="w-full">
                                {auth.user ? (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <SidebarMenuButton
                                                size="lg"
                                                className="group w-full text-sidebar-accent-foreground data-[state=open]:bg-sidebar-accent"
                                            >
                                                <Avatar className="size-8">
                                                    <AvatarFallback>
                                                        {getInitials(
                                                            auth.user.name,
                                                        )}
                                                    </AvatarFallback>
                                                </Avatar>
                                                <div className="grid flex-1 text-left text-sm leading-tight">
                                                    <span className="truncate font-medium">
                                                        {auth.user.name}
                                                    </span>
                                                    <span className="truncate text-xs text-muted-foreground">
                                                        {auth.user.email}
                                                    </span>
                                                </div>
                                            </SidebarMenuButton>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent
                                            align="end"
                                            className="w-56"
                                        >
                                            <UserMenuContent user={auth.user} />
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                ) : (
                                    <SidebarMenuButton size="lg" asChild>
                                        <Link href={login()}>Log in</Link>
                                    </SidebarMenuButton>
                                )}
                            </div>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarFooter>
            </Sidebar>

            <SidebarInset>
                <header className="flex h-16 shrink-0 items-center gap-2 border-b border-border px-4">
                    <SidebarTrigger className="-ml-1" />
                    <Separator orientation="vertical" className="mr-1 h-4" />
                    <StoreBreadcrumbs
                        items={breadcrumbs.map((item) => ({
                            title: item.title,
                            href: toUrl(item.href),
                        }))}
                    />
                </header>

                <div className="flex flex-1 flex-col p-4 md:p-6">
                    {children}
                </div>
            </SidebarInset>
        </SidebarProvider>
    );
}

// Import DropdownMenu here
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

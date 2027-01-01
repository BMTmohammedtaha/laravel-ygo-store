import { Link, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Boxes,
    CreditCard,
    FileSpreadsheet,
    FileText,
    History,
    Image,
    KeyRound,
    Languages,
    Layers,
    LayoutDashboard,
    LayoutTemplate,
    LibraryBig,
    Mail,
    Settings,
    ShieldCheck,
    ShoppingBag,
    Tags,
    TicketPercent,
    Truck,
    Users,
    type LucideIcon,
} from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import LanguageSwitcher from '@/components/language-switcher';
import { StoreBreadcrumbs } from '@/components/store/breadcrumbs';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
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
import { cn, toUrl } from '@/lib/utils';
import { login } from '@/routes';
import { dashboard } from '@/routes/admin';
import type { AdminNavGroup, BreadcrumbItem } from '@/types';

const iconMap: Record<string, LucideIcon> = {
    'layout-dashboard': LayoutDashboard,
    'bar-chart-3': BarChart3,
    history: History,
    'shopping-bag': ShoppingBag,
    users: Users,
    boxes: Boxes,
    'library-big': LibraryBig,
    layers: Layers,
    tags: Tags,
    languages: Languages,
    'file-spreadsheet': FileSpreadsheet,
    'ticket-percent': TicketPercent,
    image: Image,
    'layout-template': LayoutTemplate,
    'file-text': FileText,
    mail: Mail,
    settings: Settings,
    'credit-card': CreditCard,
    truck: Truck,
    'shield-check': ShieldCheck,
    'key-round': KeyRound,
};

export type AdminLayoutProps = {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
    navGroups?: AdminNavGroup[];
};

export default function AdminLayout({
    breadcrumbs = [],
    children,
    navGroups,
}: AdminLayoutProps) {
    const { auth, store, sidebarOpen, adminNav, direction } = usePage().props;
    const visibleNavGroups = navGroups ?? adminNav ?? [];
    const side = direction === 'rtl' ? 'right' : 'left';
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const getInitials = useInitials();

    return (
        <SidebarProvider defaultOpen={sidebarOpen}>
            <Sidebar collapsible="icon" variant="inset" side={side}>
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
                                {group.items.map((item) => {
                                    const Icon = iconMap[item.icon];
                                    const active =
                                        item.href === '/admin'
                                            ? isCurrentUrl(item.href)
                                            : isCurrentOrParentUrl(item.href);
                                    return (
                                        <SidebarMenuItem key={item.href}>
                                            <SidebarMenuButton
                                                asChild
                                                isActive={active}
                                                tooltip={{
                                                    children: item.title,
                                                }}
                                            >
                                                <Link href={item.href} prefetch>
                                                    {Icon && <Icon />}
                                                    <span>{item.title}</span>
                                                </Link>
                                            </SidebarMenuButton>
                                        </SidebarMenuItem>
                                    );
                                })}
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
                                            <UserMenuContent
                                                user={auth.user}
                                                admin
                                            />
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

            <SidebarInset
                className={cn(
                    'relative flex min-h-svh max-w-full flex-1 flex-col bg-background',
                    'peer-data-[variant=inset]:min-h-[calc(100svh-(--spacing(4)))] md:peer-data-[variant=inset]:m-2 md:peer-data-[variant=inset]:rounded-xl md:peer-data-[variant=inset]:shadow-sm',
                    direction === 'rtl'
                        ? 'md:peer-data-[variant=inset]:mr-0 md:peer-data-[variant=inset]:peer-data-[state=collapsed]:mr-0'
                        : 'md:peer-data-[variant=inset]:ml-0 md:peer-data-[variant=inset]:peer-data-[state=collapsed]:ml-0',
                )}
            >
                <header className="flex h-16 shrink-0 items-center gap-2 border-b border-border px-4">
                    <SidebarTrigger
                        className={direction === 'rtl' ? '-mr-1' : '-ml-1'}
                    />
                    <Separator
                        orientation="vertical"
                        className={direction === 'rtl' ? 'ml-1' : 'mr-1'}
                        h-4
                    />
                    <StoreBreadcrumbs
                        items={breadcrumbs.map((item) => ({
                            title: item.title,
                            href: toUrl(item.href),
                        }))}
                    />
                    <div className="ms-auto">
                        <LanguageSwitcher compact />
                    </div>
                </header>

                <div className="flex flex-1 flex-col p-4 md:p-6">
                    {children}
                </div>
            </SidebarInset>
        </SidebarProvider>
    );
}

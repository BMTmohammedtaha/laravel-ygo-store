import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import StoreLayout from '@/layouts/store/store-layout';
import AccountLayout from '@/layouts/account/account-layout';
import AdminLayout from '@/layouts/admin/admin-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
            case name.startsWith('teams/'):
                return [AppLayout, SettingsLayout];
            case name.startsWith('errors/'):
                return null;
            case name.startsWith('admin/'):
                return AdminLayout;
            case name.startsWith('storefront/') &&
                name !== 'storefront/checkout':
                return null;
            case name.startsWith('account/'):
                return [StoreLayout, AccountLayout];
            case name.startsWith('cart/'):
            case name.startsWith('checkout/'):
            case name.startsWith('orders/'):
            case name === 'storefront/checkout':
                return StoreLayout;
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

initializeTheme();

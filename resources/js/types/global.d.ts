import type { Auth } from '@/types/auth';
import type { CartSummary } from '@/types/cart';
import type { AdminNavGroup, StoreSettings } from '@/types/common';
import type { Team } from '@/types/teams';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            currentTeam: Team | null;
            teams: Team[];
            store: StoreSettings;
            cart: CartSummary;
            adminNav?: AdminNavGroup[];
            [key: string]: unknown;
        };
    }
}

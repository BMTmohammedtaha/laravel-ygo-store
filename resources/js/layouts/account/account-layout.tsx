import AccountNav from '@/components/account/account-nav';
import AccountPageHeader from '@/components/account/account-page-header';
import type { ReactNode } from 'react';

export type AccountLayoutProps = {
    title?: string;
    description?: string;
    children: ReactNode;
};

export default function AccountLayout({
    title,
    description,
    children,
}: AccountLayoutProps) {
    return (
        <div className="flex flex-col gap-6 lg:flex-row lg:gap-10">
            <AccountNav />

            <section className="min-w-0 flex-1">
                {(title || description) && (
                    <AccountPageHeader
                        title={title}
                        description={description}
                    />
                )}
                {children}
            </section>
        </div>
    );
}

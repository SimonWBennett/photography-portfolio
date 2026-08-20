import type { PropsWithChildren } from 'react';

import AdminFooter from '@/layouts/blocks/admin-footer';
import AdminHeader from '@/layouts/blocks/admin-header';

export default function AdminLayout({ children }: PropsWithChildren) {
    return (
        <div className="flex min-h-svh flex-col">
            <AdminHeader />

            <main className="mx-auto max-w-5xl flex-1">{children}</main>

            <AdminFooter />
        </div>
    );
}

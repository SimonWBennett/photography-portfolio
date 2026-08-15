import type { PropsWithChildren } from 'react';

import SiteFooter from '@/layouts/blocks/site-footer';
import SiteHeader from '@/layouts/blocks/site-header';

export default function SiteLayout({ children }: PropsWithChildren) {
    return (
        <div className="flex min-h-svh flex-col">
            <SiteHeader />

            <main className="flex-1">
                {children}
            </main>

            <SiteFooter />
        </div>
    )
}
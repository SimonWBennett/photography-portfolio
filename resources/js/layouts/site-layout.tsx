import { usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';

import SiteFooter from '@/layouts/blocks/site-footer';
import SiteHeader from '@/layouts/blocks/site-header';

export default function SiteLayout({ children }: PropsWithChildren) {
    const { site } = usePage().props;

    return (
        <div className="flex min-h-svh flex-col">
            <SiteHeader logo={site.logo} mainMenu={site.mainNavigation} />

            <main className="flex-1 mx-auto max-w-5xl">{children}</main>

            <SiteFooter />
        </div>
    );
}

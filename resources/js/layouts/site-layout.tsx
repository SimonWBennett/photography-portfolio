import { usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';

import SiteFooter from '@/layouts/blocks/site-footer';
import SiteHeader from '@/layouts/blocks/site-header';

export default function SiteLayout({ children }: PropsWithChildren) {
    const { site } = usePage().props;

    console.log(site);

    return (
        <div className="flex min-h-svh flex-col">
            <SiteHeader logo={site.logo} mainMenu={site.mainNavigation} />

            <main className="flex-1">{children}</main>

            <SiteFooter />
        </div>
    );
}

import { Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';

import { Toaster } from '@/components/ui/sonner';
import { useCurrentUrl } from '@/hooks/use-current-url';
import AdminFooter from '@/layouts/blocks/admin-footer';
import AdminHeader from '@/layouts/blocks/admin-header';
import { cn } from '@/lib/utils';
import type { AdminMenuItem } from '@/types';

function AdminMenu({ items }: { items: AdminMenuItem[] }) {
    const { isCurrentUrl } = useCurrentUrl();

    const isActiveBranch = (item: AdminMenuItem): boolean =>
        isCurrentUrl(item.href) ||
        (item.children?.some(isActiveBranch) ?? false);

    return (
        <ul className="space-y-2">
            {items.map((item) => (
                <li key={item.key}>
                    <Link
                        href={item.href}
                        aria-current={
                            isCurrentUrl(item.href) ? 'page' : undefined
                        }
                        className={cn(
                            'block rounded px-3 py-2 focus-visible:outline-2 focus-visible:outline-white',
                            isCurrentUrl(item.href)
                                ? 'bg-blue-600 text-white hover:bg-blue-700'
                                : 'hover:bg-white/10',
                        )}
                    >
                        {item.text}
                    </Link>
                    {!!item.children?.length && isActiveBranch(item) && (
                        <div className="mt-2 pl-4">
                            <AdminMenu items={item.children} />
                        </div>
                    )}
                </li>
            ))}
        </ul>
    );
}

export default function AdminLayout({ children }: PropsWithChildren) {
    const { adminMenu = [] } = usePage().props;

    return (
        <div className="flex min-h-svh flex-col md:flex-row">
            <aside className="w-full shrink-0 bg-black p-6 text-white md:w-[20vw] md:min-w-[300px]">
                <nav aria-label="Admin menu">
                    <AdminMenu items={adminMenu} />
                </nav>
            </aside>

            <div className="flex min-w-0 flex-1 flex-col">
                <AdminHeader />

                <main className="mx-auto w-full max-w-7xl flex-1">
                    {children}
                </main>

                <AdminFooter />
            </div>
            <Toaster />
        </div>
    );
}

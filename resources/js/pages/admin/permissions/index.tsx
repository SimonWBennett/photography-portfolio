import { Head, Link } from '@inertiajs/react';
import { CollectionPagination } from '@/components/image-pagination';
import type { PaginationMeta } from '@/components/image-pagination';
import { show } from '@/routes/admin/permissions';
import type { PermissionAccount } from '@/types/auth';
export default function Permissions({
    accounts,
    pagination,
}: {
    accounts: PermissionAccount[];
    pagination: PaginationMeta;
}) {
    return (
        <section className="max-w-3xl space-y-6 p-6">
            <Head title="Permissions" />
            <h1 className="text-2xl font-semibold">Permissions</h1>
            <ul className="divide-y rounded-md border">
                {accounts.map((account) => (
                    <li key={account.id}>
                        <Link
                            href={show(account.id)}
                            className="block p-4 hover:bg-muted"
                        >
                            {account.name}{' '}
                            <span className="text-sm text-muted-foreground">
                                #{account.id}
                            </span>
                            <span className="block text-sm text-muted-foreground">
                                {Object.entries(account.permissions)
                                    .filter(([, level]) => level !== 'none')
                                    .map(
                                        ([area, level]) =>
                                            area.replaceAll('-', ' ') +
                                            ' (' +
                                            level +
                                            ')',
                                    )
                                    .join(', ') || 'No administrative access'}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
            <CollectionPagination
                meta={pagination}
                label="Permission pages"
                items="accounts"
            />
        </section>
    );
}

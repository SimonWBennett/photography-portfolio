import { Head, Link } from '@inertiajs/react';
import { CollectionPagination } from '@/components/image-pagination';
import type { PaginationMeta } from '@/components/image-pagination';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import { create, show } from '@/routes/admin/users';
import type { AdminUser } from '@/types/auth';
export default function Users({
    users,
    pagination,
}: {
    users: AdminUser[];
    pagination: PaginationMeta;
}) {
    const manage = useCan('users.manage');

    return (
        <section className="max-w-3xl space-y-6 p-6">
            <Head title="Users" />
            <div className="flex justify-between">
                <h1 className="text-2xl font-semibold">Users</h1>
                {manage && (
                    <Button asChild>
                        <Link href={create()}>Add user</Link>
                    </Button>
                )}
            </div>
            <ul className="divide-y rounded-md border">
                {users.map((user) => (
                    <li key={user.id}>
                        <Link
                            className="block p-4 hover:bg-muted"
                            href={show(user.id)}
                        >
                            {user.name}
                            {user.suspended && (
                                <span className="ml-3 rounded-md bg-destructive/10 px-2 py-1 text-sm font-medium text-destructive">
                                    Suspended
                                </span>
                            )}
                            <span className="block text-sm text-muted-foreground">
                                {user.email}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
            <CollectionPagination
                meta={pagination}
                label="User pages"
                items="users"
            />
        </section>
    );
}

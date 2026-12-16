import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import { create, show } from '@/routes/admin/users';
import type { User } from '@/types/auth';
export default function Users({ users }: { users: User[] }) {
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
                            <span className="block text-sm text-muted-foreground">
                                {user.email}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}

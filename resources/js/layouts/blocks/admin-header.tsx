import { Link } from '@inertiajs/react';
import { logout } from '@/routes';
import { edit } from '@/routes/admin/profile';

export default function AdminHeader() {
    return (
        <header className="flex justify-end gap-5 border-b px-6 py-4 text-sm">
            <Link href={edit()} className="hover:underline">
                Settings
            </Link>
            <Link
                href={logout()}
                as="button"
                className="cursor-pointer hover:underline"
            >
                Log out
            </Link>
        </header>
    );
}

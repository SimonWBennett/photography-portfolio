import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/hooks/use-can';
import { show } from '@/routes/admin/permissions';
import { index, update } from '@/routes/admin/users';
import type { User } from '@/types/auth';
export default function Account({
    account,
    editable,
}: {
    account: User;
    editable: boolean;
}) {
    const permissions = useCan('permissions.read');
    const manage = useCan('users.manage');

    return (
        <section className="max-w-lg space-y-6 p-6">
            <Head title={account.name} />
            <Link className="text-sm underline" href={index()}>
                All users
            </Link>
            <h1 className="text-2xl font-semibold">{account.name}</h1>
            <p>{account.email}</p>
            {permissions && (
                <Link className="block underline" href={show(account.id)}>
                    View permissions
                </Link>
            )}
            {manage && editable && (
                <Form
                    {...update.form(account.id)}
                    className="space-y-3"
                    disableWhileProcessing
                >
                    {({ errors }) => (
                        <>
                            <Label htmlFor="name">Display name</Label>
                            <Input
                                id="name"
                                name="name"
                                defaultValue={account.name}
                                required
                            />
                            <InputError message={errors.name} />
                            <Button>Save name</Button>
                        </>
                    )}
                </Form>
            )}
        </section>
    );
}

import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import RevokeSessionsButton from '@/components/revoke-sessions-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/hooks/use-can';
import { show } from '@/routes/admin/permissions';
import { index, update, suspend, reactivate } from '@/routes/admin/users';
import type { AdminUser } from '@/types/auth';
export default function Account({
    account,
    editable,
}: {
    account: AdminUser;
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
            <p>
                {account.email} (
                {account.email_verified_at ? 'verified' : 'unverified'})
            </p>
            {manage && account.canRevokeSessions && (
                <RevokeSessionsButton account={account} />
            )}
            <section
                className="space-y-3 rounded-md border p-4"
                aria-labelledby="status"
            >
                <h2 id="status" className="font-semibold">
                    Account status
                </h2>
                <p>{account.suspended ? 'Suspended' : 'Active'}</p>
                {manage && account.canChangeSuspension && (
                    <Form
                        {...(account.suspended
                            ? reactivate.form(account.id)
                            : suspend.form(account.id))}
                        disableWhileProcessing
                    >
                        <p className="mb-3 text-sm text-muted-foreground">
                            {account.suspended
                                ? 'Reactivation clears failed login attempts and allows a fresh sign-in.'
                                : 'Suspension blocks sign-in and ends existing sessions. Permissions are preserved.'}
                        </p>
                        <Button
                            variant={
                                account.suspended ? 'default' : 'destructive'
                            }
                        >
                            {account.suspended
                                ? 'Reactivate account'
                                : 'Suspend account'}
                        </Button>
                    </Form>
                )}
            </section>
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

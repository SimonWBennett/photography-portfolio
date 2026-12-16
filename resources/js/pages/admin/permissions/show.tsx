import { Form, Head, Link, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { index, update } from '@/routes/admin/permissions';
import type {
    PermissionAccount,
    PermissionArea,
    AccessLevel,
} from '@/types/auth';

const labels: Record<AccessLevel, string> = {
    none: 'No access',
    read: 'Read-only',
    full: 'Full access',
};
export default function Permissions({
    account,
}: {
    account: PermissionAccount;
}) {
    const { abilities } = usePage().props.auth;
    const editable = abilities['permissions.manage'] && account.editable;
    const areas = Object.keys(account.permissions) as PermissionArea[];

    return (
        <section className="max-w-2xl space-y-6 p-6">
            <Head title="Account permissions" />
            <Link className="text-sm underline" href={index()}>
                All permissions
            </Link>
            <h1 className="text-2xl font-semibold">
                {account.name}{' '}
                <span className="text-muted-foreground">#{account.id}</span>
            </h1>
            {editable ? (
                <Form
                    key={JSON.stringify(account.permissions)}
                    {...update.form(account.id)}
                    disableWhileProcessing
                    className="space-y-5"
                >
                    {({ errors }) => (
                        <>
                            <p className="text-sm text-muted-foreground">
                                You can grant up to your own access level in
                                each area.
                            </p>
                            {areas.map((area) => (
                                <div
                                    key={area}
                                    className="flex items-center justify-between gap-4"
                                >
                                    <label
                                        className="capitalize"
                                        htmlFor={area}
                                    >
                                        {area.replaceAll('-', ' ')}
                                    </label>
                                    <select
                                        id={area}
                                        name={`permissions[${area}]`}
                                        defaultValue={account.permissions[area]}
                                        className="rounded-md border bg-background px-3 py-2"
                                    >
                                        <option value="none">
                                            {labels.none}
                                        </option>
                                        <option
                                            value="read"
                                            disabled={
                                                !abilities[`${area}.read`]
                                            }
                                        >
                                            {labels.read}
                                        </option>
                                        <option
                                            value="full"
                                            disabled={
                                                !abilities[`${area}.manage`]
                                            }
                                        >
                                            {labels.full}
                                        </option>
                                    </select>
                                </div>
                            ))}
                            {Object.keys(errors).length > 0 && (
                                <p role="alert">
                                    {Object.values(errors).join(' ')}
                                </p>
                            )}
                            <Button>Save permissions</Button>
                        </>
                    )}
                </Form>
            ) : (
                <dl className="divide-y">
                    {areas.map((area) => (
                        <div className="flex justify-between py-3" key={area}>
                            <dt className="capitalize">
                                {area.replaceAll('-', ' ')}
                            </dt>
                            <dd>{labels[account.permissions[area]]}</dd>
                        </div>
                    ))}
                </dl>
            )}
        </section>
    );
}

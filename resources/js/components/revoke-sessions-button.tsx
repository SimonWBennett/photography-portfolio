import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { destroy as revokeOwn } from '@/routes/admin/sessions';
import { destroy as revokeOther } from '@/routes/admin/users/sessions';
import type { AdminUser } from '@/types/auth';

export default function RevokeSessionsButton({
    account,
}: {
    account?: AdminUser;
}) {
    const [open, setOpen] = useState(false);
    const action = account ? revokeOther.form(account.id) : revokeOwn.form();

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline">Revoke all sessions</Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Revoke all sessions?</DialogTitle>
                    <DialogDescription>
                        {account
                            ? `This signs \${account.name} out on every device. Their account status and permissions will stay the same.`
                            : 'You will be signed out on every device, including this one. You will need your password and authenticator or a recovery code to sign back in.'}
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...action}
                    disableWhileProcessing
                    onFinish={() => setOpen(false)}
                >
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="outline">
                                Cancel
                            </Button>
                        </DialogClose>
                        <Button type="submit" variant="destructive">
                            Confirm revocation
                        </Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    );
}

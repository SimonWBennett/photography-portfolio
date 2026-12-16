import { Head, Link } from '@inertiajs/react';
import ManageTwoFactor from '@/components/manage-two-factor';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import { logout, home as portfolio } from '@/routes';
import { home } from '@/routes/admin';

export default function TwoFactorSetup({
    twoFactorEnabled,
}: {
    twoFactorEnabled: boolean;
}) {
    const admin = useCan('access-admin');

    return (
        <div className="space-y-6">
            <Head title="Set up two-factor authentication" />
            <ManageTwoFactor
                canManageTwoFactor
                requiresConfirmation
                twoFactorEnabled={twoFactorEnabled}
            />
            {twoFactorEnabled && (
                <>
                    <p className="text-sm">
                        Save your recovery codes somewhere safe before
                        continuing.
                    </p>
                    <Button asChild className="w-full">
                        <Link href={admin ? home() : portfolio()}>
                            {admin
                                ? 'Continue to admin'
                                : 'Continue to portfolio'}
                        </Link>
                    </Button>
                </>
            )}
            <Link href={logout()} as="button" className="text-sm underline">
                Log out
            </Link>
        </div>
    );
}

TwoFactorSetup.layout = { title: 'Finish signing in' };

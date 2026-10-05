import type { Auth } from '@/types/auth';
import type { AdminMenuItem } from '@/types/navigation';
import type { SiteConfig } from '@/types/site';

declare module 'react' {
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            site: SiteConfig;
            auth: Auth;
            adminMenu?: AdminMenuItem[];
            [key: string]: unknown;
        };
    }
}

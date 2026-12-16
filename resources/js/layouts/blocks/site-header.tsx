import { Link, usePage } from '@inertiajs/react';
import { ChevronDownIcon } from 'lucide-react';
import { logout } from '@/routes';
import { home } from '@/routes/admin';
import { edit } from '@/routes/admin/profile';
import type { MainMenu, SiteLogo } from '@/types/site';

type SiteHeaderProps = {
    logo: SiteLogo;
    mainMenu: MainMenu;
};

function MenuItems({ menu }: { menu: MainMenu }) {
    return Object.values(menu)
        .sort((first, second) => first.position - second.position)
        .map((item) => {
            const hasChildren = Object.keys(item.children).length > 0;

            return (
                <li key={item.id} className="relative">
                    <Link
                        href={item.href}
                        className="inline-flex items-center gap-1 text-sm font-medium"
                    >
                        {item.text}
                        {hasChildren && (
                            <ChevronDownIcon
                                aria-hidden="true"
                                className="size-3"
                            />
                        )}
                    </Link>
                    {hasChildren && (
                        <ul className="pointer-events-none invisible absolute top-full left-0 z-10 min-w-max rounded-md border bg-background p-2 opacity-0 shadow-md transition-[opacity,visibility] duration-150 motion-reduce:transition-none">
                            <MenuItems menu={item.children} />
                        </ul>
                    )}
                </li>
            );
        });
}

export default function SiteHeader({ logo, mainMenu }: SiteHeaderProps) {
    const { user, abilities } = usePage().props.auth;

    return (
        <header className="px-4 py-8">
            <div className="mx-auto flex max-w-5xl flex-wrap items-center gap-x-8 gap-y-4">
                <Link href="/" aria-label={`${logo.altText} Home`}>
                    <img
                        src={logo.imagePath}
                        alt={logo.altText}
                        className="mx-auto block h-auto max-w-full"
                    />
                </Link>

                <nav
                    aria-label="Main Menu"
                    className="ml-auto [&_li:is(:hover,:focus-within)>ul]:pointer-events-auto [&_li:is(:hover,:focus-within)>ul]:visible [&_li:is(:hover,:focus-within)>ul]:opacity-100 [&_ul_ul_ul]:top-0 [&_ul_ul_ul]:left-full"
                >
                    <ul className="flex flex-wrap items-center justify-center gap-x-8 gap-y-2">
                        <MenuItems menu={mainMenu} />
                        {user && (
                            <>
                                {abilities['access-admin'] && (
                                    <li>
                                        <Link href={home()}>Dashboard</Link>
                                    </li>
                                )}
                                <li>
                                    <Link href={edit()}>Settings</Link>
                                </li>
                                <li>
                                    <Link as="button" href={logout()}>
                                        Log out
                                    </Link>
                                </li>
                            </>
                        )}
                    </ul>
                </nav>
            </div>
        </header>
    );
}

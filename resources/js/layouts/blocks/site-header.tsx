import { Link } from '@inertiajs/react';
import type { MainMenu, SiteLogo } from '@/types/site';

type SiteHeaderProps = {
    logo: SiteLogo;
    mainMenu: MainMenu;
};

function MenuItems({ menu }: { menu: MainMenu }) {
    return Object.values(menu)
        .sort((first, second) => first.position - second.position)
        .map((item) => (
            <li key={item.id} className="relative">
                <Link href={item.href} className="text-sm font-medium">
                    {item.text}
                </Link>
                {Object.keys(item.children).length > 0 && (
                    <ul className="absolute top-full left-0 z-10 hidden min-w-max rounded-md border bg-background p-2 shadow-md">
                        <MenuItems menu={item.children} />
                    </ul>
                )}
            </li>
        ));
}

export default function SiteHeader({ logo, mainMenu }: SiteHeaderProps) {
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
                    className="ml-auto [&_li:focus-within>ul]:block [&_li:hover>ul]:block [&_ul_ul_ul]:top-0 [&_ul_ul_ul]:left-full"
                >
                    <ul className="flex flex-wrap items-center justify-center gap-x-8 gap-y-2">
                        <MenuItems menu={mainMenu} />
                    </ul>
                </nav>
            </div>
        </header>
    );
}

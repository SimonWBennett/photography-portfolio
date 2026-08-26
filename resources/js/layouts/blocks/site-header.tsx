import { Link } from '@inertiajs/react';
import type { SiteLogo, MainMenuItem } from '@/types/site';

type SiteHeaderProps = {
    logo: SiteLogo;
    mainMenu: MainMenuItem[];
};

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

                <nav aria-label="Main Menu" className="ml-auto">
                    <ul className="flex flex-wrap items-center justify-center gap-x-8 gap-y-2">
                        {mainMenu.map((item) => (
                            <li key={item.id}>
                                <Link
                                    href={item.href}
                                    className="text-sm font-medium"
                                >
                                    {item.text}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </nav>
            </div>
        </header>
    );
}

export type SiteLogo = {
    imagePath: string;
    altText: string;
};

export type MainMenuItem = {
    id: number;
    text: string;
    href: string;
};

export type MainMenu = Record<
    number,
    MainMenuItem & { position: number; children: MainMenu }
>;

export type SiteConfig = {
    logo: SiteLogo;
    mainNavigation: MainMenu;
};

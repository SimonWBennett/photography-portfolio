export type SiteLogo = {
    imagePath: string;
    altText: string;
};

export type MainMenuItem = {
    id: number;
    text: string;
    href: string;
};

export type SiteConfig = {
    logo: SiteLogo;
    mainNavigation: MainMenuItem[];
};

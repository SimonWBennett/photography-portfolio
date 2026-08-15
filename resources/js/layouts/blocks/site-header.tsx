export default function SiteHeader() {
    return (
        <header className="px-4 py-8">
            <section
                className="mx-auto flex max-w-5xl flex-wrap items-center gap-x-8 gap-y-4"
                aria-label="logo"
            >
                <a href="/" aria-label="Simon Bennett Home">
                    <img
                        src="/storage/logo.webp"
                        alt="Simon Bennett"
                        className="mx-auto block h-auto max-w-full"
                    />
                </a>

                <nav aria-label="primary-navigation" className="ml-auto">
                    <ul className="flex flex-wrap items-center justify-center gap-x-8 gap-y-2">
                        <li>
                            <a href="/">First Item</a>
                        </li>
                        <li>
                            <a href="#">Second Item</a>
                        </li>
                        <li>
                            <a href="#">Third Item</a>
                        </li>
                        <li>
                            <a href="#">Fourth Item</a>
                        </li>
                    </ul>
                </nav>
            </section>
        </header>
    );
}

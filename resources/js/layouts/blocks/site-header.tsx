export default function SiteHeader() {
    return (
        <header className="px-4 py-8">
            <section className="mx-auto max-w-4xl">
                <a href="/" aria-label="Simon Bennett Home">
                    <img
                        src="/storage/logo.webp"
                        alt="Simon Bennett"
                        className="mx-auto block h-auto max-w-full"
                    />
                </a>
            </section>
        </header>
    );
}

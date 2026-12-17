import { Head } from '@inertiajs/react';
import MarkdownBody from '@/components/markdown-body';

export default function Show({
    title,
    bodyHtml,
}: {
    title: string;
    bodyHtml: string;
}) {
    return (
        <article className="px-6 py-10 wrap-anywhere sm:py-16 lg:px-0">
            <Head title={title} />
            <header className="mb-10 border-b border-charcoal/20 pb-8">
                <h1 className="mb-3 text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
                    {title}
                </h1>
            </header>
            <MarkdownBody bodyHtml={bodyHtml} />
        </article>
    );
}

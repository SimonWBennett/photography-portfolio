import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import BlogPostDate from '@/components/blog-post-date';
import { index } from '@/routes/blog';

type Post = {
    title: string;
    summary: string;
    published_at: string;
    bodyHtml: string;
};

export default function Show({ title, summary, published_at, bodyHtml }: Post) {
    return (
        <article className="px-6 py-10 wrap-anywhere sm:py-16 lg:px-0">
            <Head title={title}>
                <meta name="description" content={summary} />
            </Head>
            <header className="mb-10 border-b border-charcoal/20 pb-8">
                <Link
                    href={index()}
                    className="mb-10 flex w-fit items-center gap-2 text-sm font-medium hover:underline"
                >
                    <ArrowLeft aria-hidden="true" className="size-4" />
                    All posts
                </Link>
                <h1 className="mb-3 text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
                    {title}
                </h1>
                <BlogPostDate date={published_at} />
            </header>
            <div
                className="blog-body"
                dangerouslySetInnerHTML={{ __html: bodyHtml }}
            />
        </article>
    );
}

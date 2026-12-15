import { Head, Link } from '@inertiajs/react';
import { ArrowDownRight, ArrowLeft, ArrowRight } from 'lucide-react';
import BlogPostDate from '@/components/blog-post-date';
import { show } from '@/routes/blog';

type Post = {
    slug: string;
    title: string;
    summary: string;
    published_at: string;
};

export default function Index({
    posts,
    older,
    newer,
}: {
    posts: Post[];
    older: string | null;
    newer: string | null;
}) {
    return (
        <section className="px-6 py-10 sm:py-16">
            <Head title="Blog" />
            <h1 className="mb-8 text-4xl font-semibold tracking-tight sm:text-5xl">
                Blog
            </h1>
            {posts.length === 0 && <p>No posts have been published yet.</p>}
            <ul className="divide-y divide-charcoal/20 border-y border-charcoal/20">
                {posts.map((post) => (
                    <li key={post.slug}>
                        <Link
                            href={show(post.slug)}
                            className="group grid grid-cols-[1fr_auto] items-baseline gap-x-5 gap-y-2 py-7 sm:grid-cols-[10rem_1fr_auto] sm:py-9"
                        >
                            <BlogPostDate date={post.published_at} />
                            <div className="col-start-1 row-start-2 min-w-0 wrap-anywhere sm:col-start-2 sm:row-start-1">
                                <h2 className="text-2xl font-semibold tracking-tight underline-offset-4 group-hover:underline sm:text-3xl">
                                    {post.title}
                                </h2>
                                <p className="mt-3 max-w-prose leading-7 whitespace-pre-line text-charcoal/80">
                                    {post.summary}
                                </p>
                            </div>
                            <ArrowDownRight
                                aria-hidden="true"
                                className="col-start-2 row-start-2 size-5 self-start text-forest-green sm:col-start-3 sm:row-start-1"
                            />
                        </Link>
                    </li>
                ))}
            </ul>
            {(older || newer) && (
                <nav
                    aria-label="Blog pages"
                    className="mt-8 flex gap-4 text-sm font-medium"
                >
                    {newer && (
                        <Link
                            href={newer}
                            className="flex items-center gap-2 hover:underline"
                        >
                            <ArrowLeft aria-hidden="true" className="size-4" />
                            Newer posts
                        </Link>
                    )}
                    {older && (
                        <Link
                            href={older}
                            className="ml-auto flex items-center gap-2 hover:underline"
                        >
                            Older posts
                            <ArrowRight aria-hidden="true" className="size-4" />
                        </Link>
                    )}
                </nav>
            )}
        </section>
    );
}

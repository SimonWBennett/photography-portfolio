import { Head, Link } from '@inertiajs/react';
import { index } from '@/routes/admin/blog-posts';
type Post = {
    title: string;
    summary: string;
    body: string;
    published_at: string | null;
};
export default function Show({ blogPost }: { blogPost: Post }) {
    return (
        <article className="max-w-3xl space-y-5 p-6">
            <Head title={blogPost.title} />
            <Link className="text-sm underline" href={index()}>
                All blog posts
            </Link>
            <h1 className="text-2xl font-semibold">{blogPost.title}</h1>
            <p className="text-sm text-muted-foreground">
                {blogPost.published_at ?? 'Draft'}
            </p>
            <p>{blogPost.summary}</p>
            <h2 className="font-semibold">Markdown</h2>
            <pre className="rounded-md border p-4 wrap-anywhere whitespace-pre-wrap">
                {blogPost.body}
            </pre>
        </article>
    );
}

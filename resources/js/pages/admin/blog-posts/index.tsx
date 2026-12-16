import { Head, Link } from '@inertiajs/react';
import DeleteBlogPostButton from '@/components/delete-blog-post-button';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import { create, edit, show } from '@/routes/admin/blog-posts';

type BlogPost = {
    id: number;
    title: string;
    slug: string;
    summary: string;
    published_at: string | null;
    is_scheduled: boolean;
};

const publishDate = new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

export default function Index({
    blogPosts,
}: {
    blogPosts: { data: BlogPost[] };
}) {
    const manage = useCan('blog-posts.manage');

    return (
        <div className="p-6">
            <Head title="Blog Posts" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold">Blog Posts</h1>
                {manage && (
                    <Button asChild>
                        <Link href={create()}>Create Blog Post</Link>
                    </Button>
                )}
            </div>

            {blogPosts.data.length > 0 ? (
                <ul className="divide-y rounded-md border bg-card text-card-foreground">
                    {blogPosts.data.map((post) => (
                        <li
                            key={post.id}
                            className="flex items-center pr-4 hover:bg-muted/50"
                        >
                            <Link
                                href={
                                    manage ? edit(post.slug) : show(post.slug)
                                }
                                className="flex min-w-0 flex-1 items-center justify-between gap-4 p-4 focus-visible:outline-2 focus-visible:outline-ring"
                            >
                                <div className="min-w-0 space-y-1 wrap-break-word">
                                    <h2 className="font-medium">
                                        {post.title}
                                    </h2>
                                    {post.published_at === null ? (
                                        <p className="text-sm font-medium text-red-700">
                                            Draft
                                        </p>
                                    ) : (
                                        <p
                                            className={
                                                post.is_scheduled
                                                    ? 'text-sm font-medium text-orange-700'
                                                    : 'text-sm font-medium text-green-700'
                                            }
                                        >
                                            {post.is_scheduled &&
                                                'Scheduled · '}
                                            <time dateTime={post.published_at}>
                                                {publishDate.format(
                                                    new Date(post.published_at),
                                                )}
                                            </time>
                                        </p>
                                    )}
                                    <p className="text-sm text-muted-foreground">
                                        {post.summary}
                                    </p>
                                </div>
                                <span className="text-sm font-medium underline underline-offset-4">
                                    {manage ? 'Edit' : 'View'}
                                </span>
                            </Link>
                            {manage && (
                                <DeleteBlogPostButton
                                    post={post}
                                    variant="link"
                                    preserveScroll
                                />
                            )}
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="text-sm text-muted-foreground">
                    No blog posts yet.
                </p>
            )}
        </div>
    );
}

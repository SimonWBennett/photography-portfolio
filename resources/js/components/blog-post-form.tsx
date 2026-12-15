import { Form, Head, Link } from '@inertiajs/react';
import { lazy, Suspense, useState } from 'react';
import DeleteBlogPostButton from '@/components/delete-blog-post-button';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/admin/blog-posts';

const BlogPostEditor = lazy(() => import('@/components/blog-post-editor'));

const textareaClass =
    'w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none dark:bg-input/30';

export type BlogPostFormData = {
    title: string;
    slug: string;
    summary: string;
    body: string;
    published_at: string | null;
};

function localDateTime(timestamp: string) {
    const date = new Date(timestamp);
    const local = new Date(date.getTime() - date.getTimezoneOffset() * 60_000);

    return local.toISOString().slice(0, date.getSeconds() ? 19 : 16);
}

export default function BlogPostForm({
    blogPost,
}: {
    blogPost?: BlogPostFormData;
}) {
    const [draft, setDraft] = useState(blogPost?.published_at === null);
    const heading = blogPost ? 'Edit Blog Post' : 'Create Blog Post';
    const publishTime = blogPost?.published_at
        ? localDateTime(blogPost.published_at)
        : '';

    function publicationTimestamp(value: string) {
        if (draft) {
            return null;
        }

        if (blogPost?.published_at && value === publishTime) {
            return blogPost.published_at;
        }

        return new Date(value).toISOString();
    }

    return (
        <div className="p-6">
            <Head title={heading} />
            <h1 className="mb-6 text-2xl font-semibold">{heading}</h1>
            <Form
                action={blogPost ? update(blogPost.slug) : store()}
                className="grid max-w-5xl items-start gap-6 md:grid-cols-[minmax(0,1fr)_18rem]"
                transform={(data) => ({
                    ...data,
                    published_at: publicationTimestamp(
                        String(data.published_at),
                    ),
                })}
            >
                {({ errors, processing }) => (
                    <>
                        <div className="grid min-w-0 gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="title">Title</Label>
                                <Input
                                    id="title"
                                    name="title"
                                    defaultValue={blogPost?.title}
                                    required
                                    maxLength={255}
                                    aria-describedby="title-error"
                                />
                                <InputError
                                    id="title-error"
                                    message={errors.title}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="slug">Slug</Label>
                                <Input
                                    id="slug"
                                    name="slug"
                                    defaultValue={blogPost?.slug}
                                    maxLength={255}
                                    placeholder={
                                        blogPost
                                            ? 'Leave blank to keep the current slug'
                                            : 'Generated from the title if left blank'
                                    }
                                    aria-describedby="slug-error"
                                />
                                <InputError
                                    id="slug-error"
                                    message={errors.slug}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="summary">Summary</Label>
                                <textarea
                                    id="summary"
                                    name="summary"
                                    defaultValue={blogPost?.summary}
                                    required
                                    rows={3}
                                    maxLength={5000}
                                    className={textareaClass}
                                    aria-describedby="summary-error"
                                />
                                <InputError
                                    id="summary-error"
                                    message={errors.summary}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label id="body-label">Body</Label>
                                <p
                                    id="body-hint"
                                    className="text-sm text-muted-foreground"
                                >
                                    Use Markdown for formatting. HTML and
                                    scripts are blocked.
                                </p>
                                <Suspense
                                    fallback={
                                        <div className="h-80 animate-pulse rounded-md bg-muted" />
                                    }
                                >
                                    {!import.meta.env.SSR && (
                                        <BlogPostEditor
                                            initialMarkdown={
                                                blogPost?.body ?? ''
                                            }
                                        />
                                    )}
                                </Suspense>
                                <InputError
                                    id="body-error"
                                    message={errors.body}
                                />
                            </div>
                        </div>
                        <section
                            className="grid gap-5 rounded-md border bg-card p-4 text-card-foreground"
                            aria-labelledby="publishing"
                        >
                            <h2 id="publishing" className="font-semibold">
                                Publishing
                            </h2>
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="draft"
                                    checked={draft}
                                    onCheckedChange={(checked) =>
                                        setDraft(checked === true)
                                    }
                                />
                                <Label htmlFor="draft">Draft</Label>
                            </div>
                            <div hidden={draft} className="grid gap-2">
                                <Label htmlFor="published_at">
                                    Publish date and time
                                </Label>
                                <Input
                                    id="published_at"
                                    name="published_at"
                                    type="datetime-local"
                                    defaultValue={publishTime}
                                    step={1}
                                    disabled={draft}
                                    required={!draft}
                                    aria-describedby="publish-hint publish-error"
                                />
                                <p
                                    id="publish-hint"
                                    className="text-sm text-muted-foreground"
                                >
                                    Choose a future date to schedule this post.
                                    Times are local to your device.
                                </p>
                                <InputError
                                    id="publish-error"
                                    message={errors.published_at}
                                />
                            </div>
                            <div
                                className={
                                    blogPost
                                        ? 'grid grid-cols-2 gap-2'
                                        : 'flex flex-wrap gap-2'
                                }
                            >
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className={
                                        blogPost ? 'col-span-2' : undefined
                                    }
                                >
                                    {blogPost
                                        ? 'Save changes'
                                        : draft
                                          ? 'Save draft'
                                          : 'Create post'}
                                </Button>
                                <Button asChild variant="outline">
                                    <Link href={index()}>Cancel</Link>
                                </Button>
                                {blogPost && (
                                    <DeleteBlogPostButton
                                        post={blogPost}
                                        disabled={processing}
                                    />
                                )}
                            </div>
                        </section>
                    </>
                )}
            </Form>
        </div>
    );
}

import { Form, Head } from '@inertiajs/react';
import ContentFields from '@/components/content-fields';
import type { ContentData } from '@/components/content-fields';
import DeleteContentButton from '@/components/delete-content-button';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { usePublication } from '@/hooks/use-publication';
import { index, store, update, destroy } from '@/routes/admin/blog-posts';

const textareaClass =
    'w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none dark:bg-input/30';

export type BlogPostFormData = ContentData & { summary: string };

export default function BlogPostForm({
    blogPost,
}: {
    blogPost?: BlogPostFormData;
}) {
    const publication = usePublication(blogPost?.published_at);
    const heading = blogPost ? 'Edit Blog Post' : 'Create Blog Post';

    return (
        <div className="p-6">
            <Head title={heading} />
            <h1 className="mb-6 text-2xl font-semibold">{heading}</h1>
            <Form
                action={blogPost ? update(blogPost.slug) : store()}
                className="grid max-w-5xl items-start gap-6 md:grid-cols-[minmax(0,1fr)_18rem]"
                transform={publication.transform}
            >
                {({ errors, processing }) => (
                    <ContentFields
                        content={blogPost}
                        kind="post"
                        errors={errors}
                        processing={processing}
                        publication={publication}
                        cancelUrl={index.url()}
                        deleteButton={
                            blogPost && (
                                <DeleteContentButton
                                    kind="blog post"
                                    title={blogPost.title}
                                    url={destroy.url(blogPost.slug)}
                                    disabled={processing}
                                />
                            )
                        }
                    >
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
                    </ContentFields>
                )}
            </Form>
        </div>
    );
}

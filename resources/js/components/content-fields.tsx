import { Link } from '@inertiajs/react';
import { lazy, Suspense } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { usePublication } from '@/hooks/use-publication';

const MarkdownEditor = lazy(() => import('@/components/markdown-editor'));

export type ContentData = {
    title: string;
    slug: string;
    body: string;
    published_at: string | null;
};

export default function ContentFields({
    content,
    kind,
    errors,
    processing,
    publication: { draft, setDraft, publishTime },
    cancelUrl,
    deleteButton,
    children,
}: {
    content?: ContentData;
    kind: 'post' | 'page';
    errors: Record<string, string>;
    processing: boolean;
    publication: ReturnType<typeof usePublication>;
    cancelUrl: string;
    deleteButton?: ReactNode;
    children?: ReactNode;
}) {
    return (
        <>
            <div className="grid min-w-0 gap-6">
                <div className="grid gap-2">
                    <Label htmlFor="title">Title</Label>
                    <Input
                        id="title"
                        name="title"
                        defaultValue={content?.title}
                        required
                        maxLength={255}
                        aria-describedby="title-error"
                    />
                    <InputError id="title-error" message={errors.title} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="slug">Slug</Label>
                    <Input
                        id="slug"
                        name="slug"
                        defaultValue={content?.slug}
                        maxLength={255}
                        placeholder={
                            content
                                ? 'Leave blank to keep the current slug'
                                : 'Generated from the title if left blank'
                        }
                        aria-describedby="slug-error"
                    />
                    <InputError id="slug-error" message={errors.slug} />
                </div>
                {children}
                <div className="grid gap-2">
                    <Label id="body-label">Body</Label>
                    <p id="body-hint" className="text-sm text-muted-foreground">
                        Use Markdown for formatting. HTML and scripts are
                        blocked.
                    </p>
                    <Suspense
                        fallback={
                            <div className="h-80 animate-pulse rounded-md bg-muted" />
                        }
                    >
                        {!import.meta.env.SSR && (
                            <MarkdownEditor
                                initialMarkdown={content?.body ?? ''}
                            />
                        )}
                    </Suspense>
                    <InputError id="body-error" message={errors.body} />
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
                    <Label htmlFor="published_at">Publish date and time</Label>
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
                        Choose a future date to schedule this {kind}. Times are
                        local to your device.
                    </p>
                    <InputError
                        id="publish-error"
                        message={errors.published_at}
                    />
                </div>
                <div
                    className={
                        content
                            ? 'grid grid-cols-2 gap-2'
                            : 'flex flex-wrap gap-2'
                    }
                >
                    <Button
                        type="submit"
                        disabled={processing}
                        className={content ? 'col-span-2' : undefined}
                    >
                        {content
                            ? 'Save changes'
                            : draft
                              ? 'Save draft'
                              : 'Create ' + kind}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={cancelUrl}>Cancel</Link>
                    </Button>
                    {deleteButton}
                </div>
            </section>
        </>
    );
}

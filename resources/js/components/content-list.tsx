import { Head, Link } from '@inertiajs/react';
import DeleteContentButton from '@/components/delete-content-button';
import { Button } from '@/components/ui/button';

export type ContentItem = {
    id: number;
    title: string;
    slug: string;
    summary?: string;
    published_at: string | null;
    is_scheduled: boolean;
};

const publishDate = new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

export default function ContentList({
    items,
    kind,
    manage,
    createUrl,
    itemUrl,
    deleteUrl,
}: {
    items: ContentItem[];
    kind: 'Blog Post' | 'Page';
    manage: boolean;
    createUrl: string;
    itemUrl: (slug: string) => string;
    deleteUrl: (slug: string) => string;
}) {
    return (
        <div className="p-6">
            <Head title={kind + 's'} />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold">{kind}s</h1>
                {manage && (
                    <Button asChild>
                        <Link href={createUrl}>Create {kind}</Link>
                    </Button>
                )}
            </div>

            {items.length > 0 ? (
                <ul className="divide-y rounded-md border bg-card text-card-foreground">
                    {items.map((item) => (
                        <li
                            key={item.id}
                            className="flex items-center pr-4 hover:bg-muted/50"
                        >
                            <Link
                                href={itemUrl(item.slug)}
                                className="flex min-w-0 flex-1 items-center justify-between gap-4 p-4 focus-visible:outline-2 focus-visible:outline-ring"
                            >
                                <div className="min-w-0 space-y-1 wrap-break-word">
                                    <h2 className="font-medium">
                                        {item.title}
                                    </h2>
                                    {item.published_at === null ? (
                                        <p className="text-sm font-medium text-red-700">
                                            Draft
                                        </p>
                                    ) : (
                                        <p
                                            className={
                                                item.is_scheduled
                                                    ? 'text-sm font-medium text-orange-700'
                                                    : 'text-sm font-medium text-green-700'
                                            }
                                        >
                                            {item.is_scheduled &&
                                                'Scheduled · '}
                                            <time dateTime={item.published_at}>
                                                {publishDate.format(
                                                    new Date(item.published_at),
                                                )}
                                            </time>
                                        </p>
                                    )}
                                    {item.summary && (
                                        <p className="text-sm text-muted-foreground">
                                            {item.summary}
                                        </p>
                                    )}
                                </div>
                                <span className="text-sm font-medium underline underline-offset-4">
                                    {manage ? 'Edit' : 'View'}
                                </span>
                            </Link>
                            {manage && (
                                <DeleteContentButton
                                    title={item.title}
                                    kind={
                                        kind === 'Blog Post'
                                            ? 'blog post'
                                            : 'page'
                                    }
                                    url={deleteUrl(item.slug)}
                                    variant="link"
                                    preserveScroll
                                />
                            )}
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="text-sm text-muted-foreground">
                    No {kind.toLowerCase()}s yet.
                </p>
            )}
        </div>
    );
}

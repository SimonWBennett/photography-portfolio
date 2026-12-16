import { Head, Link } from '@inertiajs/react';
import { useCan } from '@/hooks/use-can';

type PhotoBook = {
    id: number;
    title: string;
    description: string;
    images_count: number;
    cover_url: string | null;
    cover_alt: string | null;
    edit_url: string | null;
};

export default function Index({ photoBooks }: { photoBooks: PhotoBook[] }) {
    const manage = useCan('photo-books.manage');

    return (
        <div className="@container p-6">
            <Head title="Photo Books" />
            <h1 className="mb-6 text-2xl font-semibold">Photo Books</h1>

            {photoBooks.length > 0 ? (
                <ul className="grid grid-cols-1 gap-4 @2xl:grid-cols-2">
                    {photoBooks.map((photoBook) => (
                        <li key={photoBook.id} className="min-w-0">
                            {manage && photoBook.edit_url ? (
                                <Link
                                    href={photoBook.edit_url}
                                    className="flex h-full items-start gap-4 rounded-md border bg-card p-4 text-card-foreground hover:bg-muted/50 focus-visible:outline-2 focus-visible:outline-ring"
                                >
                                    <div className="flex h-20 w-24 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted/50">
                                        {photoBook.cover_url ? (
                                            <img
                                                src={photoBook.cover_url}
                                                alt={photoBook.cover_alt ?? ''}
                                                loading="lazy"
                                                className="size-full object-cover"
                                            />
                                        ) : (
                                            <span className="text-xs text-muted-foreground">
                                                No cover
                                            </span>
                                        )}
                                    </div>
                                    <div className="min-w-0 space-y-1 wrap-break-word">
                                        <h2 className="font-medium">
                                            {photoBook.title}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            {photoBook.description}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {photoBook.images_count}{' '}
                                            {photoBook.images_count === 1
                                                ? 'image'
                                                : 'images'}
                                        </p>
                                    </div>
                                </Link>
                            ) : (
                                <article className="space-y-2 rounded-md border p-4">
                                    <h2 className="font-semibold">
                                        {photoBook.title}
                                    </h2>
                                    <p>{photoBook.description}</p>
                                    <p>{photoBook.images_count} images</p>
                                </article>
                            )}
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="text-sm text-muted-foreground">
                    No photo books yet.
                </p>
            )}
        </div>
    );
}

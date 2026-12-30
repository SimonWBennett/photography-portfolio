import { Head, Link } from '@inertiajs/react';
import { CollectionPagination } from '@/components/image-pagination';
import type { PaginationMeta } from '@/components/image-pagination';
import { show } from '@/routes/photo-books';

type PhotoBook = {
    slug: string;
    title: string;
    description: string;
    cover_url: string | null;
    cover_srcset: string | null;
    cover_alt: string | null;
};

export default function Index({
    photoBooks,
    pagination,
}: {
    photoBooks: PhotoBook[];
    pagination: PaginationMeta;
}) {
    return (
        <section className="px-6 py-10 sm:py-16">
            <Head title="Photo Books" />
            <h1 className="mb-8 text-4xl font-semibold tracking-tight sm:text-5xl">
                Photo Books
            </h1>

            {photoBooks.length === 0 ? (
                <p className="text-muted-foreground">
                    No published photo books yet.
                </p>
            ) : (
                <ul className="grid gap-x-8 gap-y-10 sm:grid-cols-2">
                    {photoBooks.map((book, index) => (
                        <li key={book.slug}>
                            <article>
                                <Link
                                    href={show(book.slug)}
                                    className="group block focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                                >
                                    {book.cover_url && (
                                        <img
                                            src={book.cover_url}
                                            alt={book.cover_alt ?? ''}
                                            srcSet={
                                                book.cover_srcset ?? undefined
                                            }
                                            sizes="(min-width: 1024px) 472px, (min-width: 640px) 50vw, 100vw"
                                            loading={
                                                index === 0 ? 'eager' : 'lazy'
                                            }
                                            fetchPriority={
                                                index === 0 ? 'high' : 'auto'
                                            }
                                            className="mb-4 aspect-[3/2] w-full object-cover"
                                        />
                                    )}
                                    <h2 className="text-2xl font-semibold group-hover:underline">
                                        {book.title}
                                    </h2>
                                </Link>
                                <p className="mt-2 whitespace-pre-line text-muted-foreground">
                                    {book.description}
                                </p>
                            </article>
                        </li>
                    ))}
                </ul>
            )}
            <CollectionPagination
                meta={pagination}
                label="Photo book pages"
                items="photo books"
            />
        </section>
    );
}

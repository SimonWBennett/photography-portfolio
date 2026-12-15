import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import ImagePagination from '@/components/image-pagination';
import type { ImageOption, ImagePage } from '@/components/image-pagination';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

type Photo = ImageOption & { alt_text: string | null };

export default function BlogPostPhotoPicker({
    onClose,
    onSelect,
}: {
    onClose: () => void;
    onSelect: (photo: { src: string; altText: string }) => void;
}) {
    const { images } = usePage<{ images?: ImagePage<Photo> }>().props;
    const [term, setTerm] = useState('');
    const [query, setQuery] = useState({ search: '', page: 1 });
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        let cancel: (() => void) | undefined;
        router.reload({
            only: ['images'],
            data: query,
            preserveUrl: true,
            onCancelToken: (token) => {
                cancel = () => token.cancel();
            },
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });

        return () => cancel?.();
    }, [query]);

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Choose a photo</DialogTitle>
                    <DialogDescription>
                        Select a photo from your library to insert it in the
                        post.
                    </DialogDescription>
                </DialogHeader>
                <div className="flex gap-2">
                    <Input
                        type="search"
                        aria-label="Search photos"
                        placeholder="Search by title"
                        value={term}
                        onChange={(event) => setTerm(event.target.value)}
                        onKeyDown={(event) => {
                            if (event.key === 'Enter') {
                                event.preventDefault();
                                setQuery({ search: term, page: 1 });
                            }
                        }}
                    />
                    <Button
                        type="button"
                        onClick={() => setQuery({ search: term, page: 1 })}
                    >
                        Search
                    </Button>
                </div>
                {loading ? (
                    <p role="status">Loading photos…</p>
                ) : !images ? (
                    <p role="alert">
                        Could not load photos. Try searching again.
                    </p>
                ) : images.data.length === 0 ? (
                    <p role="status">
                        {query.search
                            ? 'No matching photos.'
                            : 'No photos available.'}
                    </p>
                ) : (
                    <>
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            {images.data.map(
                                ({ slug, title, thumbnail, url, alt_text }) => (
                                    <button
                                        key={slug}
                                        type="button"
                                        disabled={!url}
                                        className="min-w-0 overflow-hidden rounded-md border bg-card text-left hover:border-primary focus-visible:ring-2 focus-visible:ring-ring"
                                        onClick={() => {
                                            if (url) {
                                                onSelect({
                                                    src: url,
                                                    altText:
                                                        alt_text?.trim() ||
                                                        title,
                                                });
                                            }
                                        }}
                                    >
                                        <img
                                            src={thumbnail ?? url ?? undefined}
                                            alt=""
                                            className="aspect-[4/3] w-full bg-muted object-cover"
                                        />
                                        <span className="block truncate p-2 text-sm font-medium">
                                            {title}
                                        </span>
                                    </button>
                                ),
                            )}
                        </div>
                        <ImagePagination
                            meta={images.meta}
                            label="Photo pages"
                            setPage={(page) => setQuery({ ...query, page })}
                        />
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

import { Head } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useRef, useState } from 'react';
import type { PaginationMeta } from '@/components/image-pagination';
import { CollectionPagination } from '@/components/image-pagination';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';

type Photo = {
    slug: string;
    url: string;
    lightbox_url: string;
    srcset: string | null;
    width: number | null;
    height: number | null;
    alt: string;
    caption: string | null;
};

function Photograph({
    photo,
    isCover = false,
    onOpen,
}: {
    photo: Photo;
    isCover?: boolean;
    onOpen: (button: HTMLButtonElement) => void;
}) {
    const [isLandscape, setIsLandscape] = useState(
        (photo.width ?? 0) > (photo.height ?? 0),
    );
    const columnSpan = isCover
        ? 'col-span-full'
        : isLandscape
          ? 'sm:col-span-2'
          : undefined;

    return (
        <figure className={columnSpan}>
            <button
                type="button"
                aria-label={`View photo: ${photo.alt}`}
                aria-haspopup="dialog"
                onClick={({ currentTarget }) => onOpen(currentTarget)}
                className="block w-full cursor-zoom-in focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-4"
            >
                <img
                    src={photo.url}
                    srcSet={photo.srcset ?? undefined}
                    sizes={
                        isCover
                            ? '(min-width: 1024px) 976px, 100vw'
                            : isLandscape
                              ? '(min-width: 1024px) 472px, (min-width: 768px) 66vw, 100vw'
                              : '(min-width: 1024px) 220px, (min-width: 768px) 33vw, (min-width: 640px) 50vw, 100vw'
                    }
                    fetchPriority={isCover ? 'high' : 'auto'}
                    width={photo.width ?? undefined}
                    height={photo.height ?? undefined}
                    alt={photo.alt}
                    loading={isCover ? 'eager' : 'lazy'}
                    onLoad={
                        isCover
                            ? undefined
                            : ({ currentTarget: image }) =>
                                  setIsLandscape(
                                      image.naturalWidth > image.naturalHeight,
                                  )
                    }
                    className={
                        isCover
                            ? 'block h-auto w-full'
                            : 'block h-56 w-full object-cover sm:h-60'
                    }
                />
            </button>
            {photo.caption && (
                <figcaption className="mt-2 text-sm text-muted-foreground">
                    {photo.caption}
                </figcaption>
            )}
        </figure>
    );
}

export default function Show({
    title,
    description,
    cover,
    images,
    pagination,
}: {
    title: string;
    description: string;
    cover: Photo | null;
    images: Photo[];
    pagination: PaginationMeta;
}) {
    const photos = cover ? [cover, ...images] : images;
    const [selectedSlug, setSelectedSlug] = useState<string | null>(null);
    const opener = useRef<HTMLButtonElement>(null);
    const selectedIndex = photos.findIndex(
        (photo) => photo.slug === selectedSlug,
    );
    const selectedPhoto = photos[selectedIndex];

    function openPhoto(photo: Photo, button: HTMLButtonElement) {
        opener.current = button;
        setSelectedSlug(photo.slug);
    }

    function browse(offset: number) {
        if (!selectedPhoto || photos.length < 2) {
            return;
        }

        const nextIndex =
            (selectedIndex + offset + photos.length) % photos.length;
        setSelectedSlug(photos[nextIndex].slug);
    }

    return (
        <article className="px-6 py-10 sm:py-16">
            <Head title={title}>
                <meta name="description" content={description} />
            </Head>

            <header className="mb-8 max-w-2xl">
                <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                    {title}
                </h1>
                <p className="mt-4 whitespace-pre-line text-muted-foreground">
                    {description}
                </p>
            </header>

            {(cover || images.length > 0) && (
                <div className="grid grid-cols-1 gap-8 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                    {cover && (
                        <Photograph
                            photo={cover}
                            isCover
                            onOpen={(button) => openPhoto(cover, button)}
                        />
                    )}
                    {images.map((image) => (
                        <Photograph
                            key={image.slug}
                            photo={image}
                            onOpen={(button) => openPhoto(image, button)}
                        />
                    ))}
                </div>
            )}

            <CollectionPagination
                meta={pagination}
                label="Gallery pages"
                items="photos"
            />

            <Dialog
                open={Boolean(selectedPhoto)}
                onOpenChange={(open) => {
                    if (!open) {
                        setSelectedSlug(null);
                    }
                }}
            >
                <DialogContent
                    aria-describedby={undefined}
                    className="max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] gap-3 overflow-y-auto p-3 pt-10 sm:max-w-7xl sm:px-6"
                    onCloseAutoFocus={(event) => {
                        event.preventDefault();
                        opener.current?.focus();
                    }}
                    onKeyDown={(event) => {
                        if (
                            event.key === 'ArrowLeft' ||
                            event.key === 'ArrowRight'
                        ) {
                            event.preventDefault();
                            browse(event.key === 'ArrowLeft' ? -1 : 1);
                        }
                    }}
                >
                    <DialogTitle className="sr-only">
                        {title} photo viewer
                    </DialogTitle>
                    {selectedPhoto && (
                        <figure className="min-w-0">
                            <img
                                key={selectedPhoto.slug}
                                src={selectedPhoto.lightbox_url}
                                alt={selectedPhoto.alt}
                                className="mx-auto block max-h-[calc(100dvh-10rem)] max-w-full object-contain"
                            />
                            {selectedPhoto.caption && (
                                <figcaption className="mt-2 text-center text-sm text-muted-foreground">
                                    {selectedPhoto.caption}
                                </figcaption>
                            )}
                        </figure>
                    )}
                    <div className="flex items-center justify-center gap-4">
                        {photos.length > 1 && (
                            <button
                                type="button"
                                aria-label="Previous photo"
                                onClick={() => browse(-1)}
                                className="grid size-11 cursor-pointer place-items-center rounded-md hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring"
                            >
                                <ChevronLeft aria-hidden="true" />
                            </button>
                        )}
                        {selectedPhoto && (
                            <a
                                className="text-sm underline"
                                href={selectedPhoto.lightbox_url}
                            >
                                Open preview
                            </a>
                        )}
                        <span
                            aria-live="polite"
                            className="text-sm tabular-nums"
                        >
                            {selectedIndex + 1} / {photos.length}
                        </span>
                        {photos.length > 1 && (
                            <button
                                type="button"
                                aria-label="Next photo"
                                onClick={() => browse(1)}
                                className="grid size-11 cursor-pointer place-items-center rounded-md hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring"
                            >
                                <ChevronRight aria-hidden="true" />
                            </button>
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </article>
    );
}

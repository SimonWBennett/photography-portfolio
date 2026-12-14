import { Head, Link, router } from '@inertiajs/react';
import { useEcho } from '@laravel/echo-react';
import { useEffect, useState } from 'react';
import ConfirmDeleteButton from '@/components/confirm-delete-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import {
    deleteMethod,
    deleteSelected,
    edit,
    upload,
} from '@/routes/admin/photos';

type Image = {
    slug: string;
    title: string;
    status: 'staged' | 'processing' | 'complete' | 'failed';
    thumbnail: string | null;
    url: string | null;
    alt_text: string | null;
    caption: string | null;
};

function refreshImages() {
    router.reload({ only: ['images'] });
}

export default function Index({
    images,
    showLastPage,
}: {
    images: Image[];
    showLastPage: boolean;
}) {
    const totalPages = Math.max(1, Math.ceil(images.length / 6));
    const [page, setPage] = useState(() => (showLastPage ? totalPages : 1));
    const currentPage = Math.min(page, totalPages);
    const visibleImages = images.slice((currentPage - 1) * 6, currentPage * 6);
    const [previewPhotoSlug, setPreviewPhotoSlug] = useState<string | null>(
        null,
    );
    const previewPhoto = images.find(
        (image) => image.slug === previewPhotoSlug,
    );
    const [selectedPhotoSlugs, setSelectedPhotoSlugs] = useState<string[]>([]);
    const selectedVisibleCount = visibleImages.filter((image) =>
        selectedPhotoSlugs.includes(image.slug),
    ).length;
    const [isDeletingSelected, setIsDeletingSelected] = useState(false);
    const selectedImages = images.filter((image) =>
        selectedPhotoSlugs.includes(image.slug),
    );
    const hasSelectedPhotos = selectedImages.length > 0;

    function removeSelectedPhotos() {
        if (!hasSelectedPhotos || isDeletingSelected) {
            return;
        }

        router.delete(deleteSelected().url, {
            data: { slugs: selectedImages.map((image) => image.slug) },
            preserveScroll: true,
            onStart: () => setIsDeletingSelected(true),
            onSuccess: () => setSelectedPhotoSlugs([]),
            onFinish: () => setIsDeletingSelected(false),
        });
    }

    const { channel } = useEcho(
        'admin.images',
        'ImageStatusUpdated',
        refreshImages,
    );

    useEffect(() => {
        const imagesChannel = channel();

        // Catch changes made before subscribing or while disconnected.
        imagesChannel?.listen('.pusher:subscription_succeeded', refreshImages);

        return () => {
            imagesChannel?.stopListening(
                '.pusher:subscription_succeeded',
                refreshImages,
            );
        };
    }, [channel]);

    if (images.length === 0) {
        return (
            <div className="flex min-h-[calc(100svh-4rem)] flex-col p-6">
                <Head title="Photos" />
                <h1 className="text-2xl font-semibold">Photos</h1>
                <div className="flex flex-1 flex-col items-center justify-center gap-4 py-12 text-center">
                    <h2 className="text-2xl font-semibold">No photos yet</h2>
                    <p className="max-w-md text-muted-foreground">
                        Upload your first photo to start building your
                        portfolio. Your photos will appear here, ready to
                        preview and manage.
                    </p>
                    <Button
                        asChild
                        size="lg"
                        className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                    >
                        <Link href={upload()}>Add your first photo</Link>
                    </Button>
                </div>
            </div>
        );
    }

    return (
        <div className="p-6">
            <Head title="Photos" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold">Photos</h1>
                <div className="ml-auto flex gap-2">
                    <Button
                        asChild
                        className="w-[150px] cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                    >
                        <Link href={upload()}>Add Photo</Link>
                    </Button>
                    <ConfirmDeleteButton
                        className="w-[150px] shrink-0 px-2"
                        label={
                            isDeletingSelected
                                ? 'Deleting…'
                                : hasSelectedPhotos
                                  ? `Delete ${selectedImages.length} Photos`
                                  : 'Delete Selected'
                        }
                        title="Delete selected photos?"
                        description={`You are about to delete ${selectedImages.length} selected ${selectedImages.length === 1 ? 'photo' : 'photos'}.`}
                        disabled={!hasSelectedPhotos || isDeletingSelected}
                        onConfirm={removeSelectedPhotos}
                    />
                </div>
            </div>

            <div className="overflow-x-auto">
                <table className="w-full min-w-[720px] table-fixed text-left">
                    <colgroup>
                        <col className="w-12" />
                        <col className="w-40" />
                        <col />
                        <col className="w-44" />
                        <col className="w-48" />
                    </colgroup>
                    <thead>
                        <tr className="border-b">
                            <th scope="col" className="w-12 p-3">
                                <Checkbox
                                    aria-label="Select all photos on this page"
                                    disabled={isDeletingSelected}
                                    checked={
                                        selectedVisibleCount ===
                                        visibleImages.length
                                            ? true
                                            : selectedVisibleCount > 0
                                              ? 'indeterminate'
                                              : false
                                    }
                                    onCheckedChange={(checked) => {
                                        setSelectedPhotoSlugs((selected) =>
                                            checked === true
                                                ? [
                                                      ...new Set([
                                                          ...selected,
                                                          ...visibleImages.map(
                                                              (image) =>
                                                                  image.slug,
                                                          ),
                                                      ]),
                                                  ]
                                                : selected.filter(
                                                      (slug) =>
                                                          !visibleImages.some(
                                                              (image) =>
                                                                  image.slug ===
                                                                  slug,
                                                          ),
                                                  ),
                                        );
                                    }}
                                    className="cursor-pointer border-zinc-600"
                                />
                            </th>
                            <th scope="col" className="p-3">
                                Photo
                            </th>
                            <th scope="col" className="p-3">
                                Title
                            </th>
                            <th scope="col" className="p-3">
                                Conversion status
                            </th>
                            <th scope="col" className="p-3">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {visibleImages.map((image) => (
                            <tr key={image.slug} className="border-b">
                                <td className="p-3">
                                    <Checkbox
                                        aria-label={`Select photo: ${image.title}`}
                                        disabled={isDeletingSelected}
                                        checked={selectedPhotoSlugs.includes(
                                            image.slug,
                                        )}
                                        onCheckedChange={(checked) => {
                                            setSelectedPhotoSlugs((selected) =>
                                                checked === true
                                                    ? [...selected, image.slug]
                                                    : selected.filter(
                                                          (slug) =>
                                                              slug !==
                                                              image.slug,
                                                      ),
                                            );
                                        }}
                                        className="cursor-pointer border-zinc-600"
                                    />
                                </td>
                                <td className="w-40 p-3">
                                    {image.thumbnail ? (
                                        <button
                                            type="button"
                                            aria-label={`View full photo: ${image.title}`}
                                            disabled={!image.url}
                                            onClick={() =>
                                                setPreviewPhotoSlug(image.slug)
                                            }
                                            className="cursor-pointer rounded transition-opacity hover:opacity-80 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-default"
                                        >
                                            <img
                                                src={image.thumbnail}
                                                alt=""
                                                loading="lazy"
                                                className="h-20 w-32 rounded object-contain"
                                            />
                                        </button>
                                    ) : (
                                        <div className="flex h-20 w-32 items-center justify-center rounded bg-muted text-xs text-muted-foreground">
                                            No preview yet
                                        </div>
                                    )}
                                </td>
                                <td className="p-3 wrap-anywhere">
                                    {image.title}
                                </td>
                                <td className="p-3 capitalize">
                                    {image.status}
                                </td>
                                <td className="p-3">
                                    <div className="grid w-fit grid-cols-[1.5fr_1fr] gap-2">
                                        <Button
                                            asChild
                                            size="sm"
                                            className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                                        >
                                            <Link href={edit(image.slug)}>
                                                Edit
                                            </Link>
                                        </Button>
                                        <ConfirmDeleteButton
                                            label="Delete"
                                            variant="outline"
                                            title="Delete photo?"
                                            description={`You are about to delete “${image.title}”.`}
                                            size="sm"
                                            disabled={isDeletingSelected}
                                            onConfirm={() =>
                                                router.delete(
                                                    deleteMethod(image.slug)
                                                        .url,
                                                )
                                            }
                                        />
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            {totalPages > 1 && (
                <nav
                    aria-label="Photo pagination"
                    className="mt-6 flex flex-wrap items-center justify-between gap-4"
                >
                    <p className="text-sm text-muted-foreground">
                        Showing {(currentPage - 1) * 6 + 1}–
                        {Math.min(currentPage * 6, images.length)} of{' '}
                        {images.length} photos
                    </p>
                    <div className="flex flex-wrap items-center gap-3">
                        <Button
                            variant="outline"
                            disabled={currentPage === 1 || isDeletingSelected}
                            onClick={() => setPage(1)}
                        >
                            First
                        </Button>
                        <Button
                            variant="outline"
                            disabled={currentPage === 1 || isDeletingSelected}
                            onClick={() => setPage(currentPage - 1)}
                        >
                            Previous
                        </Button>
                        <span className="text-sm">
                            Page {currentPage} of {totalPages}
                        </span>
                        <Button
                            variant="outline"
                            disabled={
                                currentPage === totalPages || isDeletingSelected
                            }
                            onClick={() => setPage(currentPage + 1)}
                        >
                            Next
                        </Button>
                        <Button
                            variant="outline"
                            disabled={
                                currentPage === totalPages || isDeletingSelected
                            }
                            onClick={() => setPage(totalPages)}
                        >
                            Last
                        </Button>
                    </div>
                </nav>
            )}
            <Dialog
                open={Boolean(previewPhoto?.url)}
                onOpenChange={(open) => {
                    if (!open) {
                        setPreviewPhotoSlug(null);
                    }
                }}
            >
                <DialogContent
                    className="max-h-[95vh] max-w-[95vw] overflow-y-auto border-zinc-700 bg-zinc-900 p-4 pt-10 text-white sm:max-w-[95vw]"
                    aria-describedby={undefined}
                >
                    <div className="mx-auto w-fit max-w-full space-y-4">
                        <DialogTitle className="w-0 min-w-full text-left break-words text-white">
                            {previewPhoto?.title}
                        </DialogTitle>
                        {previewPhoto?.url && (
                            <img
                                src={previewPhoto.url}
                                alt={
                                    previewPhoto.alt_text || previewPhoto.title
                                }
                                className="mx-auto max-h-[80vh] max-w-full rounded border-4 border-white object-contain"
                            />
                        )}
                        {previewPhoto?.caption?.trim() && (
                            <p className="w-0 min-w-full text-left break-words whitespace-pre-line text-white">
                                {previewPhoto.caption}
                            </p>
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    );
}
